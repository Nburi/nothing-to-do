<?php

namespace App\Livewire\Concerns;

use App\Models\Task;
use App\Planning\Session\Phase;
use App\Services\FocusSession;
use App\Services\Planning\Capture;
use App\Services\Planning\DayLabel;
use App\Services\Planning\DueSoon;
use App\Services\Planning\SessionPlan;
use App\Services\Planning\TakeOut;
use App\Shell\TaskFace;
use App\Support\UserClock;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;

/**
 * Step focus-flex on the board component (Shell\Board): the focus screen shows the whole plan of the running
 * work session and edits it in place (minutes, order, add, take out with an optional reason), the free-mode
 * timer, and "Demnächst fällig". Both layouts render the same partials (shell/session-plan, shell/due-soon), so
 * every action here has an entry point in Werkbank and Stapel (A11: `plan`, `due_soon`).
 *
 * Expects the host component to provide: user, now, session (computed), $notice, fresh(), guard().
 */
trait ManagesFocusPlan
{
    /** The search of "Hinzufügen" in the plan. */
    public string $planSearch = '';

    /** The search of "Blockiert durch …" and the task it is for (the one being taken out). */
    public string $blockerSearch = '';

    public ?int $blockerFor = null;

    /** "Demnächst fällig" is read only while its panel is open, not on every render of the board. */
    public bool $dueOpen = false;

    /**
     * The last removal from the plan, while its notice offers "Rückgängig": the SetAside record (or none), where
     * the task stood, and what was put in its place.
     *
     * @var array{task: int, title: string, index: ?int, current: bool, minutes: ?int, record: ?array, added: ?int, ended: bool, notice: string}|null
     */
    #[Locked]
    public ?array $planUndo = null;

    /** Search results are capped; the rest is reached by typing more. */
    public const PLAN_PICK_LIMIT = 8;

    // ---- reads -------------------------------------------------------------------------------

    #[Computed]
    public function sessionPlan(): SessionPlan
    {
        return app(FocusSession::class)->plan($this->user, $this->session, $this->now);
    }

    /** The free-mode timer: worked, to the end, how it reads, for the Alpine island. */
    #[Computed]
    public function focusClock(): array
    {
        $state = $this->session;
        $clock = app(FocusSession::class)->clock($this->user, $state, $this->now);
        $tz = UserClock::timezone($this->user, $this->now);

        $span = match (true) {
            $state->blockEndsAt !== null && $state->startedAt !== null => max(1, $state->blockEndsAt - $state->startedAt),
            $state->targetMinutes !== null => $state->targetMinutes * 60,
            default => null,
        };

        return [
            'free' => $state->isFree(),
            'worked' => $clock['worked'],
            'toEnd' => $clock['to_end'],
            'span' => $span,
            'running' => $state->phase === Phase::Work && ! $state->isPaused(),
            'up' => (bool) $this->user->focus_timer_up || $clock['to_end'] === null,
            'blockEnd' => $state->blockEndsAt === null ? null : CarbonImmutable::createFromTimestamp($state->blockEndsAt)->setTimezone($tz)->format('H:i'),
            // When the work time ends, if it is a clock time (the block's end), for "noch … min Arbeitszeit bis 21:30".
            'until' => $state->blockEndsAt === null ? null : CarbonImmutable::createFromTimestamp($state->blockEndsAt)->setTimezone($tz)->format('H:i'),
            // A free session that left its block for a length can go back to it while the block runs.
            'blockNow' => $state->isFree() && $state->blockEndsAt === null ? $this->planning->runningBlockEnd()?->setTimezone($tz)->format('H:i') : null,
            'target' => $state->targetMinutes,
            'since' => $state->startedAt === null ? null : CarbonImmutable::createFromTimestamp($state->startedAt)->setTimezone($tz)->format('H:i'),
            'key' => implode('-', ['free', $state->taskId, $state->phaseStartedAt, $state->pausedAt, $state->pausedSeconds, $state->targetMinutes, $state->blockEndsAt]),
        ];
    }

    /**
     * "Hinzufügen": open tasks matching the search, To-dos and Tasks first, set-aside ones last; tasks already in the
     * plan come back separately (shown as „Im Plan“, so a search never claims "nothing found" for them).
     *
     * @return array{tasks: Collection<int, Task>, planned: Collection<int, Task>, more: int, exact: bool}
     */
    #[Computed]
    public function planPickable(): array
    {
        $found = $this->searchOpen($this->planSearch);
        $taken = $this->sessionPlan->ids();
        [$planned, $free] = $found['tasks']->partition(fn (Task $t) => in_array($t->id, $taken, true));

        return [
            'tasks' => $free->take(self::PLAN_PICK_LIMIT)->values(),
            'planned' => $this->planSearch === '' ? collect() : $planned->take(3)->values(),
            'more' => max(0, $free->count() - self::PLAN_PICK_LIMIT),
            'exact' => $found['exact'],
        ];
    }

    /**
     * Candidates for "Blockiert durch …": the other open tasks of the same project or group (decision 8), matching
     * the search. A loose task has none: the reason is not offered for it.
     *
     * @return array{tasks: Collection<int, Task>, planned: Collection<int, Task>, more: int, exact: bool}
     */
    #[Computed]
    public function blockerOptions(): array
    {
        $for = $this->blockerFor === null ? null : Task::forUser($this->user)->active()->find($this->blockerFor);
        if ($for === null || ! $for->canWait()) {
            return ['tasks' => collect(), 'planned' => collect(), 'more' => 0, 'exact' => false]; // nothing to search
        }

        $found = $this->searchOpen($this->blockerSearch, [$this->blockerFor]);
        $found['tasks'] = $found['tasks']->filter(fn (Task $t) => $for->canWaitOn($t))->values();
        $found['exact'] = $found['exact'] && $found['tasks']->isNotEmpty();

        return [
            'tasks' => $found['tasks']->take(self::PLAN_PICK_LIMIT)->values(),
            'planned' => collect(),
            'more' => max(0, $found['tasks']->count() - self::PLAN_PICK_LIMIT),
            'exact' => $found['exact'],
        ];
    }

    #[Computed]
    public function dueSoon(): array
    {
        return $this->dueOpen ? app(DueSoon::class)->for($this->user, $this->now) : [];
    }

    // ---- actions -----------------------------------------------------------------------------

    /** "Hinzufügen" / "In diese Sitzung": a task goes to the end of the plan. */
    public function addToPlan(int $taskId): void
    {
        $this->notice = null;
        if ($this->planSessionGone()) {
            return;
        }

        $this->guard(function () use ($taskId) {
            $task = Task::forUser($this->user)->active()->findOrFail($taskId);
            $before = $this->sessionPlan->ids();
            app(FocusSession::class)->addToPlan($this->user, $taskId, now: CarbonImmutable::now());
            $this->notice = __(in_array($taskId, $before, true) ? 'focus.plan.already' : 'focus.plan.added', ['title' => Str::limit($task->title, 60)]);
            // Planned by hand although it is set aside: that is fine, but say why it was not suggested.
            if (! in_array($taskId, $before, true) && ($aside = TaskFace::aside($task)) !== null) {
                $this->notice .= ' ('.$aside.')';
            }
        });
        $this->planSearch = '';
    }

    /** "„…“ als neues To-do einplanen": captured into To-dos like the capture line, then planned. */
    public function planNew(string $title): void
    {
        $this->notice = null;
        $this->resetErrorBag('planSearch');
        if ($this->planSessionGone()) {
            return;
        }

        try {
            $task = app(Capture::class)->into($this->user, $title, 'todos');
        } catch (ValidationException $e) {
            $this->addError('planSearch', $e->validator->errors()->first());

            return;
        }

        $this->addToPlan($task->id);
        $this->dispatch('items-changed');
    }

    public function setPlanMinutes(int $taskId, int $minutes): void
    {
        if ($this->planSessionGone()) {
            return;
        }

        app(FocusSession::class)->setPlanMinutes($this->user, $taskId, $minutes, CarbonImmutable::now());
        $this->fresh();
    }

    public function movePlan(int $taskId, int $index): void
    {
        if ($this->planSessionGone()) {
            return;
        }

        app(FocusSession::class)->movePlanItem($this->user, $taskId, $index, CarbonImmutable::now());
        $this->fresh();
    }

    /** "Jetzt machen" on a planned task. */
    public function switchPlan(int $taskId): void
    {
        $this->notice = null;
        if ($this->planSessionGone()) {
            return;
        }

        $this->guard(fn () => app(FocusSession::class)->switchTo($this->user, $taskId, CarbonImmutable::now()));
    }

    /**
     * Take a task out of the plan, with an optional reason (SetAside). A new blocker or a first piece takes
     * the freed place in the plan, so what comes first is right there. Undoable.
     *
     * @param  array<string, mixed>  $detail  blocker_id | title | note | days
     */
    public function removeFromPlan(int $taskId, ?string $reason = null, array $detail = []): void
    {
        $this->notice = null;
        $this->resetErrorBag();
        if ($this->planSessionGone()) {
            return;
        }

        $task = Task::forUser($this->user)->find($taskId);
        if ($task === null || $task->is_completed) {
            app(FocusSession::class)->removeFromPlan($this->user, $taskId, CarbonImmutable::now());
            $this->notice = __('focus.plan.task_gone');
            $this->fresh();

            return;
        }

        try {
            $taken = app(TakeOut::class)->take($this->user, $taskId, $reason ?: null, $detail, CarbonImmutable::now());
        } catch (ValidationException $e) {
            foreach ($e->errors() as $field => $messages) {
                $this->addError('reason.'.$field, $messages[0]);
            }

            return;
        }

        $record = $taken['record'];
        $title = Str::limit($task->title, 60);
        $this->notice = match ($reason) {
            'blocked' => __('focus.notice.blocked', ['title' => $title, 'blocker' => Str::limit((string) ($record['title'] ?? ''), 60)])
                .' '.__($taken['added'] !== null ? 'focus.notice.blocker_planned' : 'focus.notice.blocker_first'),
            'waiting' => __(($record['capped'] ?? false) ? 'focus.notice.waiting_deadline' : 'focus.notice.waiting', ['title' => $title, 'day' => DayLabel::for((string) $record['title'], UserClock::now($this->user))]),
            'not_today' => __('focus.notice.not_today', ['title' => $title]),
            'too_big' => ($record['created'] ?? null) !== null
                ? __('focus.notice.too_big', ['title' => $title, 'piece' => Str::limit((string) $record['title'], 60)])
                : __('focus.notice.removed', ['title' => $title]),
            'not_needed' => __('focus.notice.not_needed', ['title' => $title]),
            default => __('focus.notice.removed', ['title' => $title]),
        };
        $this->notice = preg_replace('/\.\.$/u', '.', $this->notice);
        $state = app(FocusSession::class)->current($this->user);
        if ($taken['ended']) {
            $this->notice .= ' '.__('focus.plan.session_over');
        } elseif ($taken['current'] && $state->taskId !== null && $state->taskId !== $taken['added']) {
            $nextTitle = Task::forUser($this->user)->whereKey($state->taskId)->value('title');
            $this->notice .= ' '.__('focus.plan.continues', ['title' => Str::limit((string) $nextTitle, 60)]);
        }
        $this->dispatch('plan-removed');

        $this->planUndo = [...$taken, 'notice' => $this->notice];
        $this->blockerSearch = '';
        $this->blockerFor = null;
        $this->fresh();
        $this->dispatch('items-changed');
    }

    /** "Rückgängig" on a removal: the reason's changes go and the task comes back to its place in the plan. */
    public function undoPlanRemoval(): void
    {
        $undo = $this->planUndo;
        $this->planUndo = null;
        if ($undo === null) {
            return;
        }

        app(TakeOut::class)->undo($this->user, $undo, CarbonImmutable::now());
        $this->notice = __('focus.notice.undone');
        $this->fresh();
        $this->dispatch('items-changed');
    }

    /** Free mode: the length of the session (null = open). */
    public function setLength(?int $minutes = null): void
    {
        $this->notice = null;
        if ($this->planSessionGone()) {
            return;
        }

        $before = count($this->session->plan);
        $after = count(app(FocusSession::class)->setLength($this->user, $minutes, CarbonImmutable::now())->plan);
        $this->notice = $minutes === null ? __('focus.length.set_open') : __('focus.length.set', ['length' => self::lengthLabel($minutes)]);
        if ($after > $before) {
            $this->notice .= ' '.trans_choice('focus.length.topped_up', $after - $before, ['count' => $after - $before]);
        }
        $this->fresh();
    }

    /** Free mode: back to "until the block ends" after a length was chosen (only while that block runs). */
    /** Decision 3: „Ohne Takt weiter“: this pomodoro session runs on free, at once. */
    public function goFree(): void
    {
        $this->notice = null;
        if ($this->planSessionGone()) {
            return;
        }

        $this->guard(function () {
            app(FocusSession::class)->toFree($this->user, CarbonImmutable::now());
            $this->notice = __('focus.free.switched');
        });
    }

    public function setLengthToBlock(): void
    {
        $this->notice = null;
        if ($this->planSessionGone()) {
            return;
        }

        $state = app(FocusSession::class)->untilBlockEnd($this->user, CarbonImmutable::now());
        $this->notice = $state->blockEndsAt === null
            ? __('focus.length.no_block')
            : __('focus.length.set_block', ['time' => CarbonImmutable::createFromTimestamp($state->blockEndsAt)->setTimezone(UserClock::timezone($this->user, $this->now))->format('H:i')]);
        $this->fresh();
    }

    /** Free mode: tapping the timer switches between time left and time worked. Remembered per user. */
    public function setCountsUp(bool $up): void
    {
        app(FocusSession::class)->setCountsUp($this->user, $up);
        unset($this->focusClock);
    }

    /** "In diese Sitzung" in "Demnächst fällig": into the plan while a session runs, else start it. */
    public function takeDue(int $taskId): void
    {
        if ($this->session->phase === Phase::Idle) {
            $this->start($taskId);
            $this->dispatch('due-close');

            return;
        }

        $this->addToPlan($taskId);
    }

    public static function lengthLabel(int $minutes): string
    {
        return $minutes % 60 === 0 && $minutes >= 60
            ? __('focus.length.hours', ['hours' => intdiv($minutes, 60)])
            : __('focus.length.minutes', ['minutes' => $minutes]);
    }

    // ---- internals ---------------------------------------------------------------------------

    /**
     * Open tasks of the four lists, To-dos first, then Tasks, Inbox and Later, set-aside ones last; narrowed by a
     * title search that ignores case, accents and ß („äpfel“ finds „Äpfel“, „cafe“ finds „Café“, „strasse“ finds
     * „Straße“). Matched in PHP: SQLite's LIKE folds ASCII only. The user's open tasks are a few hundred at most.
     *
     * @param  list<int>  $exclude
     * @return array{tasks: Collection<int, Task>, exact: bool}
     */
    private function searchOpen(string $search, array $exclude = []): array
    {
        $needle = self::fold(mb_substr(trim($search), 0, 100));
        $today = UserClock::now($this->user, $this->now)->toDateString();
        $rank = ['todos' => 0, 'tasks' => 1, 'inbox' => 2, 'later' => 3];

        $tasks = Task::forUser($this->user)->active()->whereIn('list', Task::LISTS)
            ->when($exclude !== [], fn ($q) => $q->whereNotIn('id', $exclude))
            ->with('waitsOn:id,title,is_completed')
            ->limit(2000)
            ->get()
            ->filter(fn (Task $t) => $needle === '' || str_contains(self::fold($t->title), $needle));

        return [
            'tasks' => $tasks->sortBy(fn (Task $t) => [
                ($t->waits_on_id !== null && $t->waitsOn !== null && ! $t->waitsOn->is_completed) || $t->isSnoozed($today) ? 1 : 0,
                $rank[$t->list] ?? 4,
                $t->board_position ?? PHP_INT_MAX,
                $t->sort_order,
                $t->id,
            ])->values(),
            'exact' => $needle !== '' && $tasks->contains(fn (Task $t) => self::fold($t->title) === $needle),
        ];
    }

    /** Lower case without accents (ä → a, ß → ss), for searching titles the way people type them. */
    private static function fold(string $text): string
    {
        return Str::lower(Str::ascii($text));
    }

    /** The session ended on another device: say so instead of acting on a plan that is gone. */
    private function planSessionGone(): bool
    {
        if ($this->session->phase !== Phase::Idle) {
            return false;
        }

        $this->notice = __('shell.errors.session_gone');
        $this->fresh();

        return true;
    }
}
