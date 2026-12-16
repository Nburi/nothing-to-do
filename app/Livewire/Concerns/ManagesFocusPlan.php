<?php

namespace App\Livewire\Concerns;

use App\Models\Task;
use App\Planning\Session\Phase;
use App\Services\FocusSession;
use App\Services\PaletteSearch;
use App\Services\Planning\Capture;
use App\Services\Planning\DayLabel;
use App\Services\Planning\DueSoon;
use App\Services\Planning\SessionPlan;
use App\Services\Planning\TakeOut;
use App\Support\UserClock;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\ModelNotFoundException;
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
            'target' => $state->targetMinutes,
            'since' => $state->startedAt === null ? null : CarbonImmutable::createFromTimestamp($state->startedAt)->setTimezone($tz)->format('H:i'),
            'key' => implode('-', ['free', $state->taskId, $state->phaseStartedAt, $state->pausedAt, $state->pausedSeconds, $state->targetMinutes, $state->blockEndsAt]),
        ];
    }

    /** Open tasks to plan in: To-dos and Tasks first, then Inbox and Later, matching the search. */
    #[Computed]
    public function planPickable(): Collection
    {
        $taken = $this->sessionPlan->ids();

        return $this->openTasks($this->planSearch)
            ->whereNotIn('id', $taken)
            ->limit(self::PLAN_PICK_LIMIT)
            ->get();
    }

    /** Candidates for "Blockiert durch …": any other open task, matching the search. */
    #[Computed]
    public function blockerOptions(): Collection
    {
        if ($this->blockerFor === null) {
            return collect(); // no "Blockiert durch …" open: nothing to search
        }

        return $this->openTasks($this->blockerSearch)
            ->when($this->blockerFor !== null, fn ($q) => $q->whereKeyNot($this->blockerFor))
            ->limit(self::PLAN_PICK_LIMIT)
            ->get();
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
            $title = Task::forUser($this->user)->active()->findOrFail($taskId)->title;
            $before = $this->sessionPlan->ids();
            app(FocusSession::class)->addToPlan($this->user, $taskId, now: CarbonImmutable::now());
            $this->notice = __(in_array($taskId, $before, true) ? 'focus.plan.already' : 'focus.plan.added', ['title' => Str::limit($title, 60)]);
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
            'blocked' => __('focus.notice.blocked', ['title' => $title, 'blocker' => Str::limit((string) ($record['title'] ?? ''), 60)]),
            'waiting' => __('focus.notice.waiting', ['title' => $title, 'day' => DayLabel::for((string) $record['title'], UserClock::now($this->user))]),
            'not_today' => __('focus.notice.not_today', ['title' => $title]),
            'too_big' => ($record['created'] ?? null) !== null
                ? __('focus.notice.too_big', ['title' => $title, 'piece' => Str::limit((string) $record['title'], 60)])
                : __('focus.notice.removed', ['title' => $title]),
            'not_needed' => __('focus.notice.not_needed', ['title' => $title]),
            default => __('focus.notice.removed', ['title' => $title]),
        };
        if ($taken['ended']) {
            $this->notice .= ' '.__('focus.plan.session_over');
        }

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

        app(FocusSession::class)->setLength($this->user, $minutes, CarbonImmutable::now());
        $this->notice = $minutes === null ? __('focus.length.set_open') : __('focus.length.set', ['length' => self::lengthLabel($minutes)]);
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

    /** Open tasks of the board lists (and Later), To-dos first, optionally narrowed by a title search. */
    private function openTasks(string $search)
    {
        $search = trim($search);
        $order = "CASE list WHEN 'todos' THEN 0 WHEN 'tasks' THEN 1 WHEN 'inbox' THEN 2 ELSE 3 END";

        return Task::forUser($this->user)->active()
            ->whereIn('list', Task::LISTS)
            ->when($search !== '', fn ($q) => $q->whereRaw("title LIKE ? ESCAPE '!'", [PaletteSearch::like(mb_substr($search, 0, 100))]))
            ->orderByRaw($order)
            ->orderByRaw('board_position IS NULL')
            ->orderBy('board_position')
            ->orderBy('sort_order')
            ->orderBy('id');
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
