<?php

namespace App\Planning\Session;

use App\Planning\Rhythm;
use Carbon\CarbonImmutable;

/**
 * Pomodoro session rules (REQUIREMENTS § 3) as a pure state machine. Every
 * method takes the stored state and "now" and returns the new state; nothing
 * here reads a clock or a database, so every device that asks with the same
 * state and time gets the same answer.
 *
 * Work ends → break (every fourth of the local day is long) → Ready with the
 * same task (carry-over) → start() begins a fresh 25 minutes. A device that
 * was away for hours sees Ready, never a run of phantom sessions.
 *
 * Step focus-flex: a work session runs in one of two modes, chosen when it starts.
 * - Pomodoro (default): the rules above.
 * - Free: one long work phase without forced breaks. Done moves straight on to the
 *   next task, whatever time is left. The session is counted up (worked so far) or
 *   down to its end: the end of the work block it runs in, or a length the user chose
 *   (work time, so a pause moves it), or none ("offen"). Reaching the end changes
 *   nothing by itself: the timer runs into overtime and the user decides.
 * Both modes keep a plan: the tasks after the current one, each with its minutes.
 * Done takes the next one from the plan; the caller fills the plan (the pick engine).
 */
final readonly class SessionEngine
{
    /** Shortest and longest minutes a plan item or a chosen length may have. */
    public const MIN_MINUTES = 5;

    public const MAX_ITEM_MINUTES = 480;

    public const MAX_TARGET_MINUTES = 600;

    public function __construct(
        private string $timezone,
        private Rhythm $rhythm = new Rhythm,
    ) {}

    /**
     * Start (or continue) work. Without a task id the carried-over task is used.
     * Starting during a break ends the break early. A running session is left alone.
     * From idle a new work session begins in $mode; afterwards the mode stays.
     */
    public function start(SessionState $state, ?int $taskId, CarbonImmutable $now, string $mode = SessionState::POMODORO): SessionState
    {
        $state = $this->at($state, $now);
        $task = $taskId ?? $state->taskId;

        if ($state->phase === Phase::Work || $task === null) {
            return $state;
        }

        $today = $now->setTimezone($this->timezone)->toDateString();
        $sameDay = $state->counterDate === $today;
        $t = $now->getTimestamp();

        $day = [
            'sessionsToday' => $sameDay ? $state->sessionsToday : 0,
            'counterDate' => $today,
            'doneTaskIds' => $sameDay ? $state->doneTaskIds : [],
        ];
        $phase = ['phase' => Phase::Work, 'taskId' => $task, 'phaseStartedAt' => $t, 'pausedAt' => null, 'pausedSeconds' => 0, 'pauseEndsAt' => null];

        if ($state->phase === Phase::Idle) {
            return new SessionState(...[...$phase, ...$day,
                'mode' => $mode === SessionState::FREE ? SessionState::FREE : SessionState::POMODORO,
                'startedAt' => $t,
            ]);
        }

        // Ready or a break: the same work session goes on. A task picked by hand goes first; the one that was
        // carried over keeps its place at the head of the plan, so nothing planned gets lost.
        $plan = array_values(array_diff($state->plan, [$task]));
        if ($state->taskId !== null && $state->taskId !== $task) {
            array_unshift($plan, $state->taskId);
        }

        return $state->with(...[...$phase, ...$day,
            'plan' => $plan,
            'taskWorkStart' => $state->taskId === $task ? $state->taskWorkStart : $state->workedBefore,
            'removedIds' => array_values(array_diff($state->removedIds, [$task])),
        ]);
    }

    /** Apply the time that passed: finished phases move on, up to Ready. Free work never ends by itself. */
    public function at(SessionState $state, CarbonImmutable $now): SessionState
    {
        $t = $now->getTimestamp();

        // The evening reset held the pomodoro and its time is up: the pause ended then, not when somebody looks.
        if ($state->isPaused() && $state->pauseEndsAt !== null && $t >= $state->pauseEndsAt) {
            $state = $this->resumedAt($state, $state->pauseEndsAt);
        }

        while ($state->phase->isTimed() && ! $state->isPaused() && ! ($state->isFree() && $state->phase === Phase::Work)) {
            $endsAt = $this->endsAt($state);
            if ($t < $endsAt) {
                break;
            }

            if ($state->phase === Phase::Work) {
                $state = $this->breakAfterSession($state, $endsAt, $state->taskId);
            } else {
                $state = $state->with(phase: Phase::Ready, phaseStartedAt: $endsAt, pausedSeconds: 0);
            }
        }

        return $state;
    }

    /**
     * Mark the running task done. At least 5 minutes left and a next task:
     * it starts inside the same session. Less than 5 minutes left: the break
     * starts now and the next task waits for the next session. Nothing left to
     * do: the session ends. Done for a task that is not running is a no-op, so
     * a double tap or a second device cannot do harm.
     *
     * Free mode has no breaks: the next task starts at once, whatever time is left.
     */
    public function completeTask(SessionState $state, int $taskId, ?int $nextTaskId, CarbonImmutable $now): SessionState
    {
        $state = $this->at($state, $now);

        if ($state->phase !== Phase::Work || $state->taskId !== $taskId) {
            return $state;
        }

        $minutes = $state->planMinutes;
        unset($minutes[$taskId]);
        $state = $state->with(
            doneTaskIds: [...$state->doneTaskIds, $taskId],
            plan: array_values(array_diff($state->plan, [$taskId, $nextTaskId])),
            planMinutes: $minutes,
        );

        if (! $state->isFree() && $this->remainingSeconds($state, $now) < $this->rhythm->nextTaskThresholdMinutes * 60) {
            return $this->breakAfterSession($state, $now->getTimestamp(), $nextTaskId);
        }

        if ($nextTaskId === null) {
            return $this->ended($state);
        }

        return $state->with(taskId: $nextTaskId, taskWorkStart: $this->workedSeconds($state, $now));
    }

    /**
     * The current task leaves (taken out of the plan, or swapped for another): $nextTaskId takes its place
     * inside the running phase, so the timer runs on. Without a next task the work session ends. Inside a
     * break or Ready only the carried-over task changes.
     */
    public function switchTask(SessionState $state, ?int $nextTaskId, CarbonImmutable $now, bool $keepCurrent = false): SessionState
    {
        $state = $this->at($state, $now);

        if ($state->phase === Phase::Idle || $nextTaskId === $state->taskId) {
            return $state;
        }

        if ($nextTaskId === null) {
            return $keepCurrent ? $state : $this->ended($state);
        }

        $plan = array_values(array_diff($state->plan, [$nextTaskId]));
        if ($keepCurrent && $state->taskId !== null) {
            array_unshift($plan, $state->taskId);
        }

        return $state->with(
            taskId: $nextTaskId,
            plan: $plan,
            taskWorkStart: $this->workedSeconds($state, $now),
            removedIds: array_values(array_diff($state->removedIds, [$nextTaskId])),
        );
    }

    /**
     * Leave the session without marking anything done ("back to the board").
     * Like E6, a session that is stopped early does not count toward the
     * fourth-session long break; the day's counter and done list are kept.
     */
    public function stop(SessionState $state, CarbonImmutable $now): SessionState
    {
        $state = $this->at($state, $now);

        if ($state->phase === Phase::Idle) {
            return $state;
        }

        return $this->ended($state);
    }

    public function pause(SessionState $state, CarbonImmutable $now): SessionState
    {
        $state = $this->at($state, $now);

        if (! $state->phase->isTimed() || $state->isPaused()) {
            return $state;
        }

        return $state->with(pausedAt: $now->getTimestamp());
    }

    public function resume(SessionState $state, CarbonImmutable $now): SessionState
    {
        if (! $state->isPaused()) {
            return $state;
        }

        return $this->at($this->resumedAt($state, $now->getTimestamp()), $now);
    }

    /**
     * The evening reset starts by hand while work runs (step d-reset-pause): the pomodoro waits for it. Only
     * running work is held; a break runs on (it is rest anyway) and a pause the user made stays theirs, so
     * it is still there when the reset is over. The pause ends by itself at $endsAt (at()), however the reset ends.
     */
    public function pauseForReset(SessionState $state, CarbonImmutable $now, CarbonImmutable $endsAt): SessionState
    {
        $state = $this->at($state, $now);

        if ($state->phase !== Phase::Work || $state->isPaused()) {
            return $state;
        }

        return $state->with(pausedAt: $now->getTimestamp(), pauseEndsAt: $endsAt->getTimestamp());
    }

    /** The reset ended early ("Schon fertig", "Überspringen"): give the pomodoro back, but only if the reset held it. */
    public function endReset(SessionState $state, CarbonImmutable $now): SessionState
    {
        $state = $this->at($state, $now);

        return $state->isPaused() && $state->pauseEndsAt !== null ? $this->resume($state, $now) : $state;
    }

    /** Seconds left in the running timed phase (pomodoro). Free work has no phase end: 0. */
    public function remainingSeconds(SessionState $state, CarbonImmutable $now): int
    {
        $state = $this->at($state, $now);

        if (! $state->phase->isTimed() || ($state->isFree() && $state->phase === Phase::Work)) {
            return 0;
        }

        return max(0, $this->endsAt($state) - ($state->pausedAt ?? $now->getTimestamp()));
    }

    /** The work clock: seconds worked in this work session so far, pauses and breaks not counted. */
    public function workedSeconds(SessionState $state, CarbonImmutable $now): int
    {
        $state = $this->at($state, $now);

        if ($state->phase !== Phase::Work || $state->phaseStartedAt === null) {
            return $state->workedBefore;
        }

        return $state->workedBefore + max(0, ($state->pausedAt ?? $now->getTimestamp()) - $state->phaseStartedAt - $state->pausedSeconds);
    }

    /** Seconds the current task has been worked on in this session. */
    public function taskWorkedSeconds(SessionState $state, CarbonImmutable $now): int
    {
        return max(0, $this->workedSeconds($state, $now) - $state->taskWorkStart);
    }

    /**
     * Free mode: seconds until the end of the work session (negative = overtime), or null when it is open.
     * The end of a block is a wall-clock time; a chosen length is work time, so a pause moves it.
     */
    public function secondsToEnd(SessionState $state, CarbonImmutable $now): ?int
    {
        $state = $this->at($state, $now);

        return match (true) {
            $state->phase === Phase::Idle => null,
            // A wall-clock time: it comes closer during a pause too.
            $state->blockEndsAt !== null => $state->blockEndsAt - $now->getTimestamp(),
            $state->targetMinutes !== null => $state->targetMinutes * 60 - $this->workedSeconds($state, $now),
            default => null,
        };
    }

    /**
     * Work time still to come in this work session, which the plan is measured against. Free mode: up to its
     * end (null = open). Pomodoro: inside a block the work of the pomodoros that still fit before it ends
     * (breaks are not work); outside a block the rest of the running pomodoro, or the next one.
     */
    public function workSecondsLeft(SessionState $state, CarbonImmutable $now): ?int
    {
        $state = $this->at($state, $now);

        if ($state->phase === Phase::Idle) {
            return null;
        }

        if ($state->isFree()) {
            $left = $this->secondsToEnd($state, $now);

            return $left === null ? null : max(0, $left);
        }

        $work = $this->rhythm->workMinutes * 60;
        $current = $state->phase === Phase::Work ? $this->remainingSeconds($state, $now) : 0;

        if ($state->blockEndsAt === null) {
            return $state->phase === Phase::Work ? $current : $work;
        }

        $wall = $state->blockEndsAt - $now->getTimestamp();
        if ($wall <= 0) {
            return 0;
        }

        // Walk the rhythm from now to the block's end: the rest of this phase, then break, work, break, …
        $left = min($current, $wall);
        $t = $state->phase === Phase::Work ? $current : $this->remainingSeconds($state, $now);
        $number = $state->sessionsToday + ($state->phase === Phase::Work ? 1 : 0);
        for ($guard = 0; $t < $wall && $guard < 100; $guard++) {
            if ($state->phase === Phase::Work || $guard > 0) {
                $t += $this->rhythm->breakMinutesAfter($number) * 60;
            }
            if ($t >= $wall) {
                break;
            }
            $left += min($work, $wall - $t);
            $t += $work;
            $number++;
        }

        return $left;
    }

    /** The plan filled by the caller (the pick engine) for a work session that just began. */
    public function withPlan(SessionState $state, array $plan, array $minutes): SessionState
    {
        $plan = array_values(array_unique(array_filter(array_map('intval', $plan), fn (int $id) => $id !== $state->taskId)));
        $kept = array_filter($minutes, fn ($m, $id) => in_array((int) $id, [...$plan, $state->taskId], true), ARRAY_FILTER_USE_BOTH);

        return $state->with(plan: $plan, planMinutes: array_map(fn ($m) => $this->clampItem((int) $m), $kept));
    }

    /** Put a task into the plan at $index (null = at the end). The current task or one already planned: unchanged. */
    public function addToPlan(SessionState $state, int $taskId, ?int $minutes, ?int $index = null): SessionState
    {
        if ($state->phase === Phase::Idle || $taskId === $state->taskId || in_array($taskId, $state->plan, true)) {
            return $state;
        }

        $plan = $state->plan;
        array_splice($plan, $index === null ? count($plan) : max(0, min($index, count($plan))), 0, [$taskId]);
        $planMinutes = $state->planMinutes;
        if ($minutes !== null) {
            $planMinutes[$taskId] = $this->clampItem($minutes);
        }

        return $state->with(plan: $plan, planMinutes: $planMinutes, removedIds: array_values(array_diff($state->removedIds, [$taskId])));
    }

    /** Take an upcoming task out of the plan. It is remembered, so the engine does not put it back this session. */
    public function removeFromPlan(SessionState $state, int $taskId): SessionState
    {
        if (! in_array($taskId, $state->plan, true)) {
            return $state;
        }

        $planMinutes = $state->planMinutes;
        unset($planMinutes[$taskId]);

        return $state->with(
            plan: array_values(array_diff($state->plan, [$taskId])),
            planMinutes: $planMinutes,
            removedIds: array_values(array_unique([...$state->removedIds, $taskId])),
        );
    }

    /** Remember a task as taken out of this session (the current one, when it leaves through switchTask). */
    public function forget(SessionState $state, int $taskId): SessionState
    {
        $planMinutes = $state->planMinutes;
        unset($planMinutes[$taskId]);

        return $state->with(planMinutes: $planMinutes, removedIds: array_values(array_unique([...$state->removedIds, $taskId])));
    }

    /** Minutes planned for the current or an upcoming task, between 5 minutes and 8 hours. */
    public function setMinutes(SessionState $state, int $taskId, int $minutes): SessionState
    {
        if ($taskId !== $state->taskId && ! in_array($taskId, $state->plan, true)) {
            return $state;
        }

        $planMinutes = $state->planMinutes; // not [...$a, $id => $m]: unpacking renumbers integer keys
        $planMinutes[$taskId] = $this->clampItem($minutes);

        return $state->with(planMinutes: $planMinutes);
    }

    /** Move an upcoming task to $index of the plan. */
    public function movePlanItem(SessionState $state, int $taskId, int $index): SessionState
    {
        $from = array_search($taskId, $state->plan, true);
        if ($from === false) {
            return $state;
        }

        $plan = $state->plan;
        array_splice($plan, $from, 1);
        array_splice($plan, max(0, min($index, count($plan))), 0, [$taskId]);

        return $state->with(plan: $plan);
    }

    /**
     * Decision 3 (Niels, 2026-12-17): a pomodoro session turns free at once, only this one (the setting stays). Work
     * goes on without breaks, to the end of its block or open; a break or the wait after one ends and the carried
     * task works on, free. Paused stays paused.
     */
    public function toFree(SessionState $state, CarbonImmutable $now): SessionState
    {
        $state = $this->at($state, $now);
        if ($state->phase === Phase::Idle || $state->isFree()) {
            return $state;
        }
        if ($state->phase === Phase::Work || $state->taskId === null) {
            return $state->with(mode: SessionState::FREE);
        }

        return $state->with(
            mode: SessionState::FREE,
            phase: Phase::Work,
            phaseStartedAt: $now->getTimestamp(),
            pausedAt: null,
            pausedSeconds: 0,
            pauseEndsAt: null,
        );
    }

    /**
     * Free mode: how long this work session should be (work time from its start; null = open, counted up).
     * Choosing a length replaces the end of the block, if the session had one.
     */
    public function setTarget(SessionState $state, ?int $minutes): SessionState
    {
        if ($state->phase === Phase::Idle || ! $state->isFree()) {
            return $state;
        }

        return $state->with(
            targetMinutes: $minutes === null ? null : max(self::MIN_MINUTES, min(self::MAX_TARGET_MINUTES, $minutes)),
            blockEndsAt: null,
        );
    }

    private function clampItem(int $minutes): int
    {
        return max(self::MIN_MINUTES, min(self::MAX_ITEM_MINUTES, $minutes));
    }

    private function endsAt(SessionState $state): int
    {
        $minutes = match ($state->phase) {
            Phase::Work => $this->rhythm->workMinutes,
            Phase::ShortBreak => $this->rhythm->shortBreakMinutes,
            Phase::LongBreak => $this->rhythm->longBreakMinutes,
            default => 0,
        };

        return $state->phaseStartedAt + $minutes * 60 + $state->pausedSeconds;
    }

    private function breakAfterSession(SessionState $state, int $startsAt, ?int $taskId): SessionState
    {
        $number = $state->sessionsToday + 1;
        $workEnd = min($startsAt, $state->pausedAt ?? $startsAt);
        $worked = $state->workedBefore + max(0, $workEnd - $state->phaseStartedAt - $state->pausedSeconds);

        return $state->with(
            phase: $this->rhythm->isLongBreakAfter($number) ? Phase::LongBreak : Phase::ShortBreak,
            taskId: $taskId,
            phaseStartedAt: $startsAt,
            pausedAt: null,
            pausedSeconds: 0,
            pauseEndsAt: null,
            sessionsToday: $number,
            workedBefore: $worked,
            taskWorkStart: $taskId !== null && $taskId === $state->taskId ? $state->taskWorkStart : $worked,
            plan: array_values(array_diff($state->plan, [$taskId])),
        );
    }

    /** Back to idle: the work session, its plan and its timing end; the day's counter and done list stay. */
    private function ended(SessionState $state): SessionState
    {
        return new SessionState(
            Phase::Idle,
            sessionsToday: $state->sessionsToday,
            counterDate: $state->counterDate,
            doneTaskIds: $state->doneTaskIds,
        );
    }

    /** Count the pause up to $at as paused time and run on from there. */
    private function resumedAt(SessionState $state, int $at): SessionState
    {
        return $state->with(pausedAt: null, pauseEndsAt: null, pausedSeconds: $state->pausedSeconds + max(0, $at - $state->pausedAt));
    }
}
