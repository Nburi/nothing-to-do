<?php

namespace App\Services;

use App\Models\PomodoroSession;
use App\Models\Task;
use App\Models\User;
use App\Planning\Rhythm;
use App\Planning\Session\Phase;
use App\Planning\Session\SessionEngine;
use App\Planning\Session\SessionState;
use App\Services\Planning\PlanningContext;
use App\Services\Planning\SessionPlan;
use App\Services\Planning\Suggestions;
use App\Support\TaskMutator;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Refactor step 1.7: the session engine wired to storage (R1, R9; risks F14,
 * C14). The server owns the state; every device asks this service and renders
 * what it gets back, so two devices can never disagree about the timer.
 *
 * Every write runs in a transaction that locks the user's row, so a laptop and
 * a phone tapping Done at the same moment are applied one after the other —
 * and because SessionEngine::completeTask() ignores a task that is no longer
 * running, the second tap changes nothing (Done is idempotent).
 *
 * Task ids are resolved through the user's own active tasks; a foreign,
 * deleted or completed id is a ModelNotFoundException, like everywhere else.
 *
 * The rhythm is the refactor's fixed 25 / 5 / 15 (REQUIREMENTS § 3), not the
 * old per-user Pomodoro settings, which belong to the old screens.
 *
 * Step focus-flex:
 * - A new work session starts in the user's mode (`users.focus_pomodoro`): pomodoro or free.
 * - It knows where it ends: the end of the pomodoro block it starts in, else (free mode) a length
 *   the user picks later, else nothing (counted up).
 * - It gets a plan at its start: the engine's picks after the started task until the work time
 *   is planned (Suggestions::fillSession). Done takes the next task from the plan; only an empty
 *   plan asks the engine again (as before). The plan is edited here: add, remove, minutes, order.
 */
final class FocusSession
{
    /** An open free session (no end) plans this much work after the current task. */
    public const OPEN_PLAN_MINUTES = 25;

    public function __construct(
        private Rhythm $rhythm = new Rhythm,
        private Suggestions $suggestions = new Suggestions,
    ) {}

    /** The current state with elapsed time applied. Read-only: nothing is written. */
    public function current(User $user, ?CarbonImmutable $now = null): SessionState
    {
        $now ??= CarbonImmutable::now();
        $row = PomodoroSession::query()->where('user_id', $user->id)->first();

        return $this->engine($user, $now)->at($row?->sessionState() ?? SessionState::idle(), $now);
    }

    public function remainingSeconds(User $user, ?CarbonImmutable $now = null): int
    {
        $now ??= CarbonImmutable::now();

        return $this->engine($user, $now)->remainingSeconds($this->current($user, $now), $now);
    }

    /** The plan of the running work session with its minutes, for the focus screen and the API. Read-only. */
    public function plan(User $user, ?SessionState $state = null, ?CarbonImmutable $now = null): SessionPlan
    {
        $now ??= CarbonImmutable::now();
        $state ??= $this->current($user, $now);

        return SessionPlan::of($user, $state, $this->engine($user, $now), $now);
    }

    /** The timing of the running work session (worked, to its end, work left), in seconds. Read-only. */
    public function clock(User $user, SessionState $state, ?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();
        $engine = $this->engine($user, $now);

        return [
            'worked' => $engine->workedSeconds($state, $now),
            'to_end' => $engine->secondsToEnd($state, $now),
            'work_left' => $engine->workSecondsLeft($state, $now),
            'phase_left' => $engine->remainingSeconds($state, $now),
        ];
    }

    /**
     * Start work. Without a task id the carried-over task continues (after a break). A new work session
     * starts in the user's mode, learns the end of the block it runs in and gets its plan.
     */
    public function start(User $user, ?int $taskId = null, ?CarbonImmutable $now = null): SessionState
    {
        Cache::forget(self::undoKey($user)); // decision 2: a new start ends the way back to the session stopped before
        $task = $taskId !== null ? $this->activeTask($user, $taskId) : null;
        $mode = $user->focus_pomodoro === false ? SessionState::FREE : SessionState::POMODORO;

        return $this->mutate($user, $now, function (SessionEngine $e, SessionState $s, CarbonImmutable $t) use ($user, $task, $mode) {
            $before = $e->at($s, $t);
            $after = $e->start($before, $task?->id, $t, $mode);

            if ($before->phase !== Phase::Idle || $after->phase !== Phase::Work) {
                return $after;
            }

            $context = PlanningContext::for($user, $t);
            $after = $after->with(blockEndsAt: $context->runningBlockEnd()?->getTimestamp());

            return $this->planned($user, $e, $after, $t, $context);
        });
    }

    /**
     * Mark the running task done: the task itself is completed through
     * TaskMutator (same side effects as every other completion path), and the
     * engine decides between "next task in this session", "break now" and
     * "session over". A task that is not the running one changes nothing —
     * neither the session nor the task.
     */
    public function complete(User $user, int $taskId, ?int $nextTaskId = null, ?CarbonImmutable $now = null): SessionState
    {
        $next = $nextTaskId !== null ? $this->activeTask($user, $nextTaskId) : null;

        return $this->mutate($user, $now, fn (SessionEngine $e, SessionState $s, CarbonImmutable $t) => $this->completeIn($user, $e, $s, $t, $taskId, $next?->id));
    }

    /**
     * Done from the session view (A15): like complete(), with the next task
     * from the session's plan, or (plan used up) chosen by the pick engine.
     * Pomodoro: with at least 5 minutes left it starts inside this session;
     * otherwise it waits for the next one. Free: it starts at once. With nothing
     * left to do the session ends and the board shows the next suggestion.
     */
    public function done(User $user, int $taskId, ?CarbonImmutable $now = null): SessionState
    {
        return $this->mutate($user, $now, function (SessionEngine $e, SessionState $s, CarbonImmutable $t) use ($user, $taskId) {
            $before = $e->at($s, $t);
            $next = $before->phase === Phase::Work && $before->taskId === $taskId ? $this->nextOf($user, $before, $t) : null;

            return $this->completeIn($user, $e, $s, $t, $taskId, $next);
        });
    }

    public function pause(User $user, ?CarbonImmutable $now = null): SessionState
    {
        return $this->mutate($user, $now, fn (SessionEngine $e, SessionState $s, CarbonImmutable $t) => $e->pause($s, $t));
    }

    public function resume(User $user, ?CarbonImmutable $now = null): SessionState
    {
        return $this->mutate($user, $now, fn (SessionEngine $e, SessionState $s, CarbonImmutable $t) => $e->resume($s, $t));
    }

    /** The evening reset started by hand while work runs: the pomodoro waits until $endsAt (SessionEngine::pauseForReset). */
    public function pauseForReset(User $user, CarbonImmutable $endsAt, ?CarbonImmutable $now = null): SessionState
    {
        return $this->mutate($user, $now, fn (SessionEngine $e, SessionState $s, CarbonImmutable $t) => $e->pauseForReset($s, $t, $endsAt));
    }

    /** The reset ended early: the pomodoro runs on, if the reset was what held it. */
    public function endReset(User $user, ?CarbonImmutable $now = null): SessionState
    {
        return $this->mutate($user, $now, fn (SessionEngine $e, SessionState $s, CarbonImmutable $t) => $e->endReset($s, $t));
    }

    /** Leave the session without marking anything done. */
    public function stop(User $user, ?CarbonImmutable $now = null): SessionState
    {
        return $this->mutate($user, $now, fn (SessionEngine $e, SessionState $s, CarbonImmutable $t) => $e->stop($s, $t));
    }

    /** Decision 3: the running pomodoro session goes on free (no breaks); the person's setting stays as it is. */
    public function toFree(User $user, ?CarbonImmutable $now = null): SessionState
    {
        return $this->mutate($user, $now, fn (SessionEngine $e, SessionState $s, CarbonImmutable $t) => $e->toFree($s, $t));
    }

    private static function undoKey(User $user): string
    {
        return 'focus-stop-undo:'.$user->id;
    }

    /** How long „Session beenden“ can be taken back (decision 2). */
    public const UNDO_STOP_MINUTES = 10;

    /**
     * Decision 2 (Niels, 2026-12-17): stop, keeping what undoStop() needs to let the session run on.
     *
     * @return array{state: array<string, mixed>, at: int, token: string}
     */
    public function stopForUndo(User $user, ?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();
        $before = null;
        $this->mutate($user, $now, function (SessionEngine $e, SessionState $s, CarbonImmutable $t) use (&$before) {
            $before = $e->at($s, $t);

            return $e->stop($s, $t);
        });

        // A token that every start() forgets: once another session started (and maybe ended), nothing comes back.
        $token = Str::random(20);
        Cache::put(self::undoKey($user), $token, now()->addMinutes(self::UNDO_STOP_MINUTES + 1));

        return ['state' => $before->toArray(), 'at' => $now->getTimestamp(), 'token' => $token];
    }

    /**
     * „Rückgängig“ after „Session beenden“: the session runs on where it stopped, plan, timer and counters included.
     * The stopped minutes count as a pause (a paused session stays paused). Only while nothing else started and
     * within UNDO_STOP_MINUTES; returns whether it ran on.
     *
     * @param  array{state: array<string, mixed>, at: int}  $record  from stopForUndo()
     */
    public function undoStop(User $user, array $record, ?CarbonImmutable $now = null): bool
    {
        $now ??= CarbonImmutable::now();
        if ($now->getTimestamp() - (int) $record['at'] > self::UNDO_STOP_MINUTES * 60) {
            return false;
        }

        $restored = false;
        $this->mutate($user, $now, function (SessionEngine $e, SessionState $s, CarbonImmutable $t) use ($user, $record, &$restored) {
            $before = SessionState::fromArray($record['state']);
            if ($e->at($s, $t)->phase !== Phase::Idle || $before->phase === Phase::Idle) {
                return $s; // something new runs, or there was nothing to take back
            }
            if (($record['token'] ?? null) === null || Cache::get(self::undoKey($user)) !== $record['token']) {
                return $s; // a session started since (and maybe ended)
            }
            if ($before->taskId !== null && ! Task::forUser($user)->active()->whereKey($before->taskId)->exists()) {
                return $s; // its task was finished or deleted meanwhile
            }
            $restored = true;
            $gap = max(0, $t->getTimestamp() - (int) $record['at']);

            return $before->pausedAt === null ? $before->with(pausedSeconds: $before->pausedSeconds + $gap) : $before;
        });

        return $restored;
    }

    // ---- the plan (step focus-flex) -----------------------------------------------------------

    /**
     * Put a task into the running session's plan, at the end or at $index. Minutes default to its size.
     *
     * @throws ModelNotFoundException a foreign, done or deleted task
     */
    public function addToPlan(User $user, int $taskId, ?int $minutes = null, ?int $index = null, ?CarbonImmutable $now = null): SessionState
    {
        $task = $this->activeTask($user, $taskId);

        return $this->mutate($user, $now, fn (SessionEngine $e, SessionState $s, CarbonImmutable $t) => $e->addToPlan($e->at($s, $t), $task->id, $minutes, $index));
    }

    /**
     * Take a task out of the plan. The current task makes room for the next one in the plan (or the engine's
     * next pick); with nothing left the work session ends. Taken-out tasks are not put back this session.
     */
    public function removeFromPlan(User $user, int $taskId, ?CarbonImmutable $now = null): SessionState
    {
        return $this->mutate($user, $now, function (SessionEngine $e, SessionState $s, CarbonImmutable $t) use ($user, $taskId) {
            $s = $e->at($s, $t);
            if ($s->taskId !== $taskId) {
                return $e->removeFromPlan($s, $taskId);
            }

            $s = $e->forget($s, $taskId);

            return $e->switchTask($s, $this->nextOf($user, $s, $t), $t);
        });
    }

    /** "Jetzt machen" on a planned task: it becomes the current one, the current one goes back to the plan's top. */
    public function switchTo(User $user, int $taskId, ?CarbonImmutable $now = null, bool $keepCurrent = true): SessionState
    {
        $task = $this->activeTask($user, $taskId);

        return $this->mutate($user, $now, function (SessionEngine $e, SessionState $s, CarbonImmutable $t) use ($user, $task, $keepCurrent) {
            $s = $e->at($s, $t);
            // The task that steps back keeps only what it still needs, so the plan's sum does not jump.
            if ($keepCurrent && $s->taskId !== null && $s->taskId !== $task->id && $s->phase === Phase::Work) {
                $planned = $s->minutesFor($s->taskId)
                    ?? Task::forUser($user)->find($s->taskId)?->toPlannedTask()->remainingMinutes()
                    ?? $this->rhythm->workMinutes;
                $s = $e->setMinutes($s, $s->taskId, $planned - intdiv($e->taskWorkedSeconds($s, $t), 60));
            }

            return $e->switchTask($s, $task->id, $t, keepCurrent: $keepCurrent);
        });
    }

    public function setPlanMinutes(User $user, int $taskId, int $minutes, ?CarbonImmutable $now = null): SessionState
    {
        return $this->mutate($user, $now, fn (SessionEngine $e, SessionState $s, CarbonImmutable $t) => $e->setMinutes($e->at($s, $t), $taskId, $minutes));
    }

    public function movePlanItem(User $user, int $taskId, int $index, ?CarbonImmutable $now = null): SessionState
    {
        return $this->mutate($user, $now, fn (SessionEngine $e, SessionState $s, CarbonImmutable $t) => $e->movePlanItem($e->at($s, $t), $taskId, $index));
    }

    /**
     * Free mode: how long this work session should be (null = open). A longer session gets its plan topped up
     * with the engine's next picks; nothing planned is ever taken out by this.
     */
    public function setLength(User $user, ?int $minutes, ?CarbonImmutable $now = null): SessionState
    {
        return $this->mutate($user, $now, function (SessionEngine $e, SessionState $s, CarbonImmutable $t) use ($user, $minutes) {
            $s = $e->setTarget($e->at($s, $t), $minutes);
            if ($minutes === null || $s->taskId === null || ! $s->isFree()) {
                return $s;
            }

            return $this->toppedUp($user, $e, $s, $t);
        });
    }

    /** Free mode: the session ends with the pomodoro block running now again (after a length was chosen). */
    public function untilBlockEnd(User $user, ?CarbonImmutable $now = null): SessionState
    {
        $now ??= CarbonImmutable::now();
        $end = PlanningContext::for($user, $now)->runningBlockEnd();

        return $this->mutate($user, $now, function (SessionEngine $e, SessionState $s, CarbonImmutable $t) use ($user, $end) {
            $s = $e->at($s, $t);
            if ($end === null || $s->phase === Phase::Idle || ! $s->isFree()) {
                return $s;
            }

            return $this->toppedUp($user, $e, $s->with(targetMinutes: null, blockEndsAt: $end->getTimestamp()), $t);
        });
    }

    /** Free mode: the timer reads the time worked (true) or the time left (false). Remembered per user. */
    public function setCountsUp(User $user, bool $up): void
    {
        $user->forceFill(['focus_timer_up' => $up])->save();
    }

    // ---- internals -----------------------------------------------------------------------------

    private function completeIn(User $user, SessionEngine $e, SessionState $s, CarbonImmutable $t, int $taskId, ?int $nextId): SessionState
    {
        $before = $e->at($s, $t);
        $after = $e->completeTask($before, $taskId, $nextId, $t);

        $accepted = $before->phase === Phase::Work && $before->taskId === $taskId;
        if ($accepted) {
            $task = Task::query()->where('user_id', $user->id)->whereKey($taskId)->first();
            if ($task !== null && ! $task->is_completed) {
                TaskMutator::applyUpdate($task, $user, ['is_completed' => true]);
            }
        }

        return $after;
    }

    /**
     * The task that comes after the current one: the first planned task that is still open, else the engine's
     * pick (skipping what this session already did or took out), else none.
     */
    private function nextOf(User $user, SessionState $state, CarbonImmutable $now): ?int
    {
        if ($state->plan !== []) {
            $open = Task::forUser($user)->active()->whereIn('id', $state->plan)->pluck('id')->map(fn ($id) => (int) $id)->all();
            foreach ($state->plan as $id) {
                if (in_array($id, $open, true)) {
                    return $id;
                }
            }
        }

        if ($state->taskId === null) {
            return null;
        }

        return $this->suggestions->nextInSession($user, $state->taskId, $now, [...$state->removedIds, ...$state->doneTaskIds]);
    }

    /** A work session that just began: its current task's minutes and the plan for the work time it has. */
    private function planned(User $user, SessionEngine $e, SessionState $state, CarbonImmutable $now, PlanningContext $context): SessionState
    {
        $task = Task::forUser($user)->find($state->taskId);
        $left = $e->workSecondsLeft($state, $now);
        $own = min(SessionEngine::MAX_ITEM_MINUTES, max(SessionEngine::MIN_MINUTES, $task?->toPlannedTask()->remainingMinutes() ?? $this->rhythm->workMinutes));

        if ($left === null) {
            // Open (counted up): the current task with its size, and one short stretch after it.
            $room = self::OPEN_PLAN_MINUTES;
        } else {
            // A bounded session: the current task gets what fits, the rest of the work time is planned.
            $own = max(SessionEngine::MIN_MINUTES, min($own, intdiv($left, 60)));
            $room = max(0, intdiv($left, 60) - $own);
        }

        $fill = $this->suggestions->fillSession($user, $state->taskId, $room, $state->doneTaskIds, $now, $context);

        return $e->withPlan($state, $fill['plan'], [$state->taskId => $own] + $fill['minutes']);
    }

    /** A longer session: plan more until the work time is planned again. */
    private function toppedUp(User $user, SessionEngine $e, SessionState $state, CarbonImmutable $now): SessionState
    {
        $plan = SessionPlan::of($user, $state, $e, $now);
        $room = $plan->workMinutesLeft === null ? 0 : $plan->workMinutesLeft - $plan->plannedMinutes;
        if ($room < Suggestions::MIN_FILL_MINUTES) {
            return $state;
        }

        $last = $state->plan === [] ? $state->taskId : $state->plan[count($state->plan) - 1];
        $fill = $this->suggestions->fillSession($user, $last, $room, [$state->taskId, ...$state->plan, ...$state->removedIds, ...$state->doneTaskIds], $now);

        foreach ($fill['plan'] as $id) {
            $state = $e->addToPlan($state, $id, $fill['minutes'][$id] ?? null);
        }

        return $state;
    }

    /** @param  Closure(SessionEngine, SessionState, CarbonImmutable): SessionState  $change */
    private function mutate(User $user, ?CarbonImmutable $now, Closure $change): SessionState
    {
        $now ??= CarbonImmutable::now();

        return DB::transaction(function () use ($user, $now, $change) {
            $row = PomodoroSession::query()->where('user_id', $user->id)->lockForUpdate()->first()
                ?? PomodoroSession::query()->forceCreate(['user_id' => $user->id, 'state' => SessionState::idle()->toArray()]);

            $state = $change($this->engine($user, $now), $row->sessionState(), $now);

            $row->update(['state' => $state->toArray()]);

            return $state;
        });
    }

    /**
     * The engine needs a timezone only to decide which local day "today" is
     * (the long-break counter resets daily, E3/E8). Users store a UTC offset,
     * not an IANA zone, so the offset in force right now is passed as a fixed
     * offset — exact for that one question, DST included.
     */
    private function engine(User $user, CarbonImmutable $now): SessionEngine
    {
        $minutes = $user->utcOffsetMinutes(Carbon::instance($now));
        $zone = sprintf('%s%02d:%02d', $minutes < 0 ? '-' : '+', intdiv(abs($minutes), 60), abs($minutes) % 60);

        return new SessionEngine($zone, $this->rhythm);
    }

    private function activeTask(User $user, int $id): Task
    {
        return Task::query()->where('user_id', $user->id)->active()->findOrFail($id);
    }
}
