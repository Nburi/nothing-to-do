<?php

namespace App\Livewire\Shell;

use App\Livewire\Concerns\ManagesFocusPlan;
use App\Models\EventCategory;
use App\Models\Task;
use App\Models\User;
use App\Planning\Battery;
use App\Planning\ResetStage;
use App\Planning\Session\Phase;
use App\Planning\Session\SessionState;
use App\Services\FocusSession;
use App\Services\Planning\BoardOrder;
use App\Services\Planning\CrunchDecisions;
use App\Services\Planning\CrunchOverview;
use App\Services\Planning\CrunchView;
use App\Services\Planning\DayLabel;
use App\Services\Planning\DeadlineOffer;
use App\Services\Planning\EveningReset;
use App\Services\Planning\FreeTimeIdeas;
use App\Services\Planning\IdeaOffer;
use App\Services\Planning\PlanningContext;
use App\Services\Planning\Suggestion;
use App\Services\Planning\Suggestions;
use App\Services\Planning\SundayReview;
use App\Services\Planning\TodoSession;
use App\Services\Projects\Bundle;
use App\Services\Projects\NextSteps;
use App\Support\TaskMutator;
use App\Support\UserClock;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * The new app (refactor step 2.2): board while idle, focus during a session (R1, CONVENTIONS 1).
 *
 * One component renders both layouts, Werkbank (≥ 720 px) and Stapel (< 720 px); CSS decides
 * which one shows, so a resize never loses state and both always offer the same actions (A11).
 * The server owns the session (FocusSession); the timer is an Alpine island that only counts
 * down what the server said (risk C5). Board and session are sibling regions of the shell root,
 * which is where step 3.1 hangs the signature moment "The board folds away" (CONVENTIONS 10).
 */
#[Layout('layouts.shell')]
class Board extends Component
{
    use ManagesFocusPlan;

    /** Loose tasks shown per list before „Alle zeigen" (4.5 #7). */
    public const LIST_LIMIT = 40;

    /** Rows of the „Wichtig" reminder before "+ N more" (step 4.6); the rest sits at the top of its list. */
    public const IMPORTANT_LIMIT = 3;

    /** A calm one-line message after an action (shown inline, never an alert). */
    public ?string $notice = null;

    /** The task "Fertig" just finished, while its notice offers "Rückgängig" (O11). */
    #[Locked]
    public ?int $undoDoneId = null;

    /**
     * „Kleiner einstufen“ just changed this task's size (persona review R3): its notice offers „Rückgängig“.
     *
     * @var array{id: int, size: ?string, notice: string}|null
     */
    #[Locked]
    public ?array $shrinkUndo = null;

    /**
     * Decision 2: „Session beenden“ just ended a session; its notice offers „Rückgängig“ (FocusSession::undoStop).
     *
     * @var array{record: array{state: array<string, mixed>, at: int}, notice: string}|null
     */
    #[Locked]
    public ?array $stopUndo = null;

    /** The exact notice the undo belongs to: any other notice replaces it and the button goes. */
    public ?string $undoNotice = null;

    /**
     * Lists whose column (and Stapel sheet) shows every loose task, after „Alle zeigen" (4.5 #7). Page state
     * only: a reload shows the first LIST_LIMIT again. Every loose task is loaded anyway, so it costs no query.
     *
     * @var list<string>
     */
    #[Locked]
    public array $showAll = [];

    /** The nudge links to /board?reset=1 (step 3.3): offer the reset even before the nudge time (EveningNudge::offerFrom). */
    #[Locked]
    public bool $resetRequested = false;

    /** Decision 7: a guided tour was started (?rundgang=…): the evening offer does not cover what it points at. */
    #[Locked]
    public bool $touring = false;

    /**
     * The quiet „Bis wann?" after marking an undated task „Wichtig" (step d-bis-wann): null, the question
     * (set = null) or its confirmation with Undo (set = the date). Server-written, so locked.
     *
     * @var array{task: int, title: string, set: ?string, label: ?string}|null
     */
    #[Locked]
    public ?array $deadlineOffer = null;

    /** The Ideen page's Inbox tab links to /board?open=inbox (step 3.4): open that list once. */
    #[Locked]
    public ?string $open = null;

    public function mount(): void
    {
        $this->resetRequested = request()->boolean('reset');
        $this->touring = request()->filled('rundgang');
        $open = request()->query('open');
        $this->open = is_string($open) && in_array($open, Task::LISTS, true) ? $open : null;
        // Hub family run: the „Deadlines“ widget opens „Demnächst fällig“ (/board?due=1).
        $this->dueOpen = request()->boolean('due');
    }

    // ---- reads -------------------------------------------------------------------------------

    #[Computed]
    public function user(): User
    {
        return Auth::user();
    }

    #[Computed]
    public function now(): CarbonImmutable
    {
        return CarbonImmutable::now();
    }

    #[Computed]
    public function session(): SessionState
    {
        return app(FocusSession::class)->current($this->user, $this->now);
    }

    public function inSession(): bool
    {
        return $this->session->phase !== Phase::Idle;
    }

    /** Tonight's reset (step 3.2): hidden, offered, running or asking the battery. */
    #[Computed]
    public function resetStage(): ResetStage
    {
        $stage = app(EveningReset::class)->stage($this->user, $this->resetRequested, $this->inSession(), $this->now);

        // Decision 5: „Nur Liste“ offers no „Feierabend“ by itself (asked for with ?reset=1, it still comes).
        // Hub family run: the daily prompts only for someone who works in sessions (or switched the time tools on).
        return $stage === ResetStage::Offer && ! $this->resetRequested && ($this->listOnly || $this->touring || ! $this->usesFocus())
            ? ResetStage::Hidden : $stage;
    }

    /**
     * Decision 5: „Nur Liste“ (User::listOnly). The plan this render already read answers it for everyone with a block
     * in the coming days, so the board asks the database only for an account without one (query budget, step 5.2).
     */
    #[Computed]
    public function listOnly(): bool
    {
        if ($this->user->show_time_tools) {
            return false;
        }
        foreach ($this->planning->blocks as $blocks) {
            if ($blocks !== []) {
                return false;
            }
        }

        return $this->user->listOnly();
    }

    /** The reset countdown for the timer island (the same sessionTimer, wall-clock based). */
    #[Computed]
    public function resetTimer(): array
    {
        $remaining = app(EveningReset::class)->remainingSeconds($this->user, $this->now);
        $running = $this->resetStage === ResetStage::Running;

        return [
            'remaining' => $remaining,
            'total' => EveningReset::MINUTES * 60,
            'running' => $running,
            'key' => ($running ? 'run-' : 'idle-').$remaining,
        ];
    }

    /** The answers of the open „Bis wann?" question: choice => date. Empty while there is no question. */
    #[Computed]
    public function deadlineChoices(): array
    {
        if ($this->deadlineOffer === null || $this->deadlineOffer['set'] !== null) {
            return [];
        }

        return app(DeadlineOffer::class)->choices($this->user, $this->now);
    }

    /**
     * One read of the plan (open tasks, categories, blocks, slots) for this render. The pick, the free-time
     * idea and the crunch used to read it three times each (step 5.2: 51 queries on /board, now fewer).
     */
    #[Computed]
    public function planning(): PlanningContext
    {
        // The cards are read once for the board; the pick engine takes the hidden steps from them.
        return PlanningContext::for($this->user, $this->now, hiddenStepIds: $this->cards->flatMap(fn (Bundle $b) => $b->hidden)->values()->all());
    }

    #[Computed]
    public function suggestion(): Suggestion
    {
        return app(Suggestions::class)->current($this->user, $this->now, $this->planning);
    }

    /**
     * The To-do session (2026-11-24): the To-dos of the day in one card at the top of the To-dos
     * column. It holds the most urgent loose To-dos that fit into 25 minutes; the rest waits.
     */
    #[Computed]
    public function todoSession(): TodoSession
    {
        return app(Suggestions::class)->todoSession($this->user, $this->now, $this->planning);
    }

    /** Free time (step 3.4): the idea from Later, "mine", or why there is none; and the free slot for the time line. */
    #[Computed]
    public function idea(): IdeaOffer
    {
        return app(FreeTimeIdeas::class)->current($this->user, $this->now, $this->planning);
    }

    /**
     * Step 4.2: the crunch, live. The board in board mode counts as having seen the warning
     * (no push for it); during a session it only shows a quiet entry, so it is not "seen".
     */
    #[Computed]
    public function crunch(): CrunchView
    {
        return app(CrunchOverview::class)->for($this->user, $this->now, seen: ! $this->inSession(), context: $this->planning);
    }

    /**
     * Step 4.3: projects and groups with something to do now, by board column. Each is one card
     * with at most its next two steps (NextSteps), so a project never turns into a wall (F10).
     *
     * @return array<string, Collection<int, Bundle>>
     */
    #[Computed]
    public function bundles(): array
    {
        $all = $this->cards;
        $this->bundled = $all->flatMap(fn (Bundle $b) => $b->bundled)->all();

        $out = [];
        foreach (Task::LISTS as $list) {
            $out[$list] = $all->filter(fn (Bundle $b) => $b->list === $list && ! $b->resting && $b->visible->isNotEmpty())->values();
        }

        return $out;
    }

    /**
     * Every project and group in the shared board order, the calm rule applied (step 4.8).
     *
     * @return Collection<int, Bundle>
     */
    #[Computed]
    public function cards(): Collection
    {
        return app(NextSteps::class)->bundles($this->user);
    }

    /**
     * Step 4.8 (C29): the cards the calm board keeps off the board, by column. They show as one line
     * each in a fold; their steps are not suggested until the card is woken up ("Nach oben holen").
     *
     * @return array<string, Collection<int, Bundle>>
     */
    #[Computed]
    public function resting(): array
    {
        $out = [];
        foreach (Task::LISTS as $list) {
            $out[$list] = $this->cards->filter(fn (Bundle $b) => $b->resting && $b->list === $list && $b->open > 0)->values();
        }

        return $out;
    }

    /** Ids of the open steps the bundle cards stand for; set by bundles(). @var list<int> */
    private array $bundled = [];

    /** Step 4.4: 'sunday' or 'monday' when the board shows the quiet line to the Sunday review, else null. */
    #[Computed]
    public function reviewOffer(): ?string
    {
        $today = CarbonImmutable::parse(UserClock::now($this->user, $this->now)->toDateString());

        return SundayReview::offeredOn($today) ? ($today->isSunday() ? 'sunday' : 'monday') : null;
    }

    /**
     * Every loose open task (steps of a project or group sit in its card, the To-do session's To-dos in
     * its card) in the user's one shared board order (step 4.8).
     *
     * @return Collection<int, Task>
     */
    #[Computed]
    public function loose(): Collection
    {
        $this->bundles; // fills $this->bundled
        $inTodoSession = $this->todoSession->tasks->pluck('id')->all();

        return Task::forUser($this->user)->active()
            ->whereNotIn('id', [...$this->bundled, ...$inTodoSession])
            ->with('area')
            ->inBoardOrder()
            ->get();
    }

    /**
     * The „Wichtig" band (step 4.8, Niels 2026-11-24): marked To-dos and Tasks stand in a band at the very
     * top of the board, in the shared order, and leave their column. The engine order is unchanged:
     * deadline, „Wichtig", board order (step 4.6). The Inbox keeps its marked tasks (the sort needs them).
     *
     * @return Collection<int, Task>
     */
    #[Computed]
    public function band(): Collection
    {
        return $this->loose->filter(fn (Task $t) => $t->is_important && in_array($t->list, Task::WORK_LISTS, true))->values();
    }

    /** @return array<string, Collection<int, Task>> loose tasks per list, without the band (steps of a project or group sit in its card) */
    #[Computed]
    public function lists(): array
    {
        $bandIds = $this->band->pluck('id')->all();
        $tasks = $this->loose->reject(fn (Task $t) => in_array($t->id, $bandIds, true))->groupBy('list');

        $out = [];
        foreach (Task::LISTS as $list) {
            $out[$list] = $tasks->get($list, collect());
        }

        return $out;
    }

    /**
     * Open tasks marked „Wichtig" (step 4.6, R5): To-dos, Tasks, then the Inbox. Later is parked on
     * purpose (R6): a dropped task keeps its mark in its list but stays out of the reminder.
     *
     * @return Collection<int, Task>
     */
    #[Computed]
    public function important(): Collection
    {
        $order = ['todos', 'tasks', 'inbox'];

        return $this->todoSession->tasks->concat($this->loose)
            ->filter(fn (Task $t) => $t->is_important && in_array($t->list, $order, true))
            ->sortBy(fn (Task $t) => array_search($t->list, $order, true)) // stable: keeps the board order inside a list
            ->values();
    }

    /** @return array<string, int> what each column shows: loose tasks plus the steps on its cards */
    #[Computed]
    public function counts(): array
    {
        $out = [];
        foreach ($this->lists as $list => $tasks) {
            $out[$list] = $tasks->count() + $this->bundles[$list]->sum(fn (Bundle $b) => $b->visible->count())
                + ($list === 'todos' ? $this->todoSession->tasks->count() : 0)
                + $this->band->where('list', $list)->count();
        }

        return $out;
    }

    /** The first card of a list for a Stapel pile: a card's first step, else the first loose task. */
    public function topOf(string $list): ?Task
    {
        $first = $this->entries[$list]->first();

        return ($list === 'todos' ? $this->todoSession->first() : null)
            ?? ($first === null ? null : ($first['bundle']?->visible->first() ?? $first['task']));
    }

    /**
     * What a column shows below the To-do session card: its cards and loose tasks in the one shared
     * order (step 4.8, variant A: one slot per card). Each entry is
     * ['ref' => 'task:1'|'project:2'|'group:3', 'bundle' => ?Bundle, 'task' => ?Task].
     *
     * @return array<string, Collection<int, array{ref: string, bundle: ?Bundle, task: ?Task}>>
     */
    #[Computed]
    public function entries(): array
    {
        $out = [];
        foreach (Task::LISTS as $list) {
            $cards = $this->bundles[$list]->map(fn (Bundle $b) => ['ref' => $b->ref(), 'at' => $b->position, 'bundle' => $b, 'task' => null]);
            $tasks = $this->lists[$list]->take($this->shownOf($list))->map(fn (Task $t) => ['ref' => BoardOrder::ref($t), 'at' => $t->board_position ?? PHP_INT_MAX, 'bundle' => null, 'task' => $t]);

            // sortBy is stable: equal places keep the cards ahead of the loose tasks.
            $out[$list] = $cards->concat($tasks)->sortBy('at')->values()->map(fn (array $e) => ['ref' => $e['ref'], 'bundle' => $e['bundle'], 'task' => $e['task']]);
        }

        return $out;
    }

    /** How many loose tasks a list shows: LIST_LIMIT, or all after „Alle zeigen" (4.5 #7). */
    public function shownOf(string $list): int
    {
        return in_array($list, $this->showAll, true) ? PHP_INT_MAX : self::LIST_LIMIT;
    }

    /** „Alle zeigen" / „Weniger zeigen" on a list with more than LIST_LIMIT loose tasks (4.5 #7). */
    public function toggleShowAll(string $list): void
    {
        if (! in_array($list, Task::LISTS, true)) {
            return;
        }

        $this->showAll = in_array($list, $this->showAll, true)
            ? array_values(array_diff($this->showAll, [$list]))
            : [...$this->showAll, $list];
        unset($this->entries);
    }

    #[Computed]
    public function sessionTask(): ?Task
    {
        $id = $this->session->taskId;

        return $id === null ? null : Task::forUser($this->user)->with('area')->find($id);
    }

    #[Computed]
    public function nextInSession(): ?Task
    {
        $task = $this->sessionTask;
        if ($task === null) {
            return null;
        }

        // Step focus-flex: the plan says what comes next; only an empty plan asks the engine (as Done does).
        $planned = $this->sessionPlan->upcoming->first();
        if ($planned !== null) {
            return $planned['task'];
        }

        $state = $this->session;
        $nextId = app(Suggestions::class)->nextInSession($this->user, $task->id, $this->now, [...$state->removedIds, ...$state->doneTaskIds]);

        return $nextId === null ? null : Task::forUser($this->user)->find($nextId);
    }

    /** Seconds left in the running phase and its full length, for the timer island. */
    #[Computed]
    public function timer(): array
    {
        $state = $this->session;
        $remaining = app(FocusSession::class)->remainingSeconds($this->user, $this->now);
        $total = match ($state->phase) {
            Phase::Work => 25 * 60,
            Phase::ShortBreak => 5 * 60,
            Phase::LongBreak => 15 * 60,
            default => 0,
        };

        return [
            'remaining' => $remaining,
            'total' => $total,
            'paused' => $state->isPaused(),
            'running' => $state->phase->isTimed() && ! $state->isPaused(),
            // Changes whenever the server state changes, so the island re-initialises.
            'key' => implode('-', [$state->phase->value, $state->taskId, $state->phaseStartedAt, $state->pausedAt, $state->pausedSeconds]),
        ];
    }

    /** Tasks finished today (local day), newest first. */
    #[Computed]
    public function doneToday(): Collection
    {
        $tz = UserClock::timezone($this->user, $this->now);
        $start = $this->now->setTimezone($tz)->startOfDay()->utc();

        return Task::forUser($this->user)
            ->where('is_completed', true)
            ->where('completed_at', '>=', $start)
            ->orderByDesc('completed_at')
            ->limit(5)
            ->get();
    }

    /**
     * Today's blocks on a time line around now: pomodoro blocks are "work", others "fixed".
     *
     * @return array{from: int, to: int, now: float, segments: list<array>, free: string, ticks: list<array>}
     */
    #[Computed]
    public function timeline(): array
    {
        $tz = UserClock::timezone($this->user, $this->now);
        $local = $this->now->setTimezone($tz);
        $date = $local->toDateString();

        $categories = EventCategory::forUser($this->user)->get()->keyBy('id');
        $blocks = $this->planning->blocks[$date] ?? [];

        $from = max(0, min($local->hour - 1, 18));
        $to = min(24, max($from + 6, $local->hour + 4));
        $segments = [];

        foreach ($blocks as $block) {
            $start = $block->start->setTimezone($tz);
            $end = $block->end->setTimezone($tz);
            $category = $block->categoryId !== null ? $categories->get($block->categoryId) : null;
            $isWork = (bool) $category?->pomodoro_enabled;

            $s = $start->hour + $start->minute / 60;
            $e = $end->toDateString() !== $date ? 24.0 : $end->hour + $end->minute / 60;
            $from = (int) min($from, floor($s));
            $to = (int) max($to, ceil($e));

            $segments[] = [
                'start' => $s,
                'end' => $e,
                'kind' => $isWork ? 'work' : 'fixed',
                'label' => $block->title ?? $category?->name ?? '',
                'time' => $start->format('H:i'),
            ];
        }

        $to = min(24, $to);
        $ticks = [];
        $step = ($to - $from) > 8 ? 3 : 1;
        for ($h = $from; $h <= $to; $h += $step) {
            $ticks[] = ['hour' => $h, 'label' => sprintf('%02d', $h % 24)];
        }

        return [
            'from' => $from,
            'to' => $to,
            'now' => $local->hour + $local->minute / 60,
            'segments' => $segments,
            'ticks' => $ticks,
            'free' => $this->freeLabel($this->idea),
        ];
    }

    /** The free slot in words (step 3.4): "Frei bis 21:00", "Ganzer Tag frei", "Frei ab 21:30", … */
    public function freeLabel(IdeaOffer $idea, bool $withMine = true): string
    {
        $slot = $idea->slot;
        if ($slot === null) {
            return __('shell.free.none');
        }

        $tz = UserClock::timezone($this->user, $this->now);
        $from = $slot->from->setTimezone($tz)->format('H:i');
        $until = $slot->until->setTimezone($tz)->format('H:i');

        $label = match (true) {
            $idea->slotIsNow && $slot->wholeDay => __('shell.free.whole_day'),
            $idea->slotIsNow && $slot->untilMidnight => __('shell.free.until_midnight'),
            $idea->slotIsNow => __('shell.free.until', ['time' => $until]),
            $slot->untilMidnight => __('shell.free.from', ['time' => $from]),
            default => __('shell.free.between', ['from' => $from, 'until' => $until]),
        };

        return $withMine && $idea->mine ? __('shell.free.mine', ['free' => $label]) : $label;
    }

    /** "um 19:30" today, "morgen um 07:00", or a weekday. */
    public function whenLabel(?CarbonImmutable $at): ?string
    {
        if ($at === null) {
            return null;
        }

        $tz = UserClock::timezone($this->user, $this->now);
        $local = $at->setTimezone($tz);
        $today = $this->now->setTimezone($tz)->startOfDay();
        $days = (int) $today->diffInDays($local->startOfDay());
        $time = $local->format('H:i');

        return match (true) {
            $days === 0 => __('shell.when.today', ['time' => $time]),
            $days === 1 => __('shell.when.tomorrow', ['time' => $time]),
            default => __('shell.when.day', ['day' => $local->locale(app()->getLocale())->isoFormat('dddd'), 'time' => $time]),
        };
    }

    // ---- actions -----------------------------------------------------------------------------

    /** Start the suggestion, a task picked from a list, or (no id) the carried-over task. */
    public function start(?int $taskId = null): void
    {
        $this->notice = null;
        $this->stopUndo = null; // a new session: the one ended before is not brought back any more
        $taskId ??= $this->session->phase === Phase::Idle ? $this->suggestion->task?->id : null;

        if ($taskId === null && $this->session->taskId === null) {
            $this->notice = __('shell.errors.nothing_to_start');

            return;
        }

        $this->guard(fn () => app(FocusSession::class)->start($this->user, $taskId, CarbonImmutable::now()));
        $this->dispatch('shell-peek-close');
    }

    public function another(): void
    {
        $this->notice = null;
        app(Suggestions::class)->another($this->user, CarbonImmutable::now());
        $this->fresh();
    }

    /** "Andere" on the free-time idea: the next one from Later, never one shown earlier today (F9). */
    public function anotherIdea(): void
    {
        $this->notice = null;
        app(FreeTimeIdeas::class)->another($this->user, CarbonImmutable::now());
        $this->fresh();
    }

    /** "Meins behalten" (action keep_mine): this free slot, or the next one today, stays free. */
    public function keepMine(): void
    {
        $this->notice = null;
        app(FreeTimeIdeas::class)->keepMine($this->user, CarbonImmutable::now());
        $this->fresh();
    }

    /** Undo of "Meins behalten". */
    public function undoMine(): void
    {
        $this->notice = null;
        app(FreeTimeIdeas::class)->undoMine($this->user, CarbonImmutable::now());
        $this->fresh();
    }

    public function setBattery(string $level): void
    {
        $battery = Battery::tryFrom($level);
        if ($battery === null) {
            return;
        }

        app(Suggestions::class)->setBattery($this->user, $battery, CarbonImmutable::now());
        $this->fresh();
    }

    /** "Los" on the reset screen, or "Abschalten" by hand from the board or a session. */
    public function beginReset(): void
    {
        $this->notice = null;
        app(EveningReset::class)->begin($this->user, CarbonImmutable::now());
        $this->fresh();
        $this->dispatch('shell-peek-close');
    }

    /** "Überspringen" or "Schon fertig": silent, nothing is counted (R2). */
    public function closeReset(): void
    {
        // Hub family run: skipping the offer is the end of it; the battery question follows only a reset that ran.
        $skipped = $this->resetStage === ResetStage::Offer;
        app(EveningReset::class)->close($this->user, CarbonImmutable::now());
        if ($skipped) {
            app(EveningReset::class)->answerBattery($this->user, null, CarbonImmutable::now());
        }
        $this->fresh();
    }

    /** Hub family run: „Nicht mehr anbieten“ – no evening offer by itself on any day (times in the settings bring it back). */
    public function neverOfferReset(): void
    {
        app(\App\Services\Planning\EveningNudge::class)->save($this->user, array_fill_keys(\App\Services\Planning\EveningNudge::WEEKDAYS, ''));
        app(EveningReset::class)->close($this->user, CarbonImmutable::now());
        app(EveningReset::class)->answerBattery($this->user, null, CarbonImmutable::now());
        $this->fresh();
        $this->notice = __('shell.reset.never_done');
    }

    /** Someone who has worked in a session at least once, or switched the time tools on. */
    private function usesFocus(): bool
    {
        return (bool) $this->user->show_time_tools || \App\Models\PomodoroSession::where('user_id', $this->user->id)->exists();
    }

    /** The battery question at the end of the reset; "later" counts as Okay (G4). */
    public function answerBattery(string $level): void
    {
        $battery = Battery::tryFrom($level);
        if ($battery === null && $level !== 'later') {
            return;
        }

        app(EveningReset::class)->answerBattery($this->user, $battery, CarbonImmutable::now());
        $this->fresh();
    }

    /**
     * Mark or unmark a task „Wichtig" (action `important`, step 4.6, R5). The button says which
     * state it wants, so a double tap or a second device cannot flip it back.
     */
    public function setImportant(int $taskId, bool $important): void
    {
        $this->notice = null;
        $this->guard(function () use ($taskId, $important) {
            $task = Task::forUser($this->user)->active()->findOrFail($taskId);
            $wasMarked = (bool) $task->is_important;
            $task = TaskMutator::applyUpdate($task, $this->user, ['is_important' => $important]);

            if ($important && ! $wasMarked && app(DeadlineOffer::class)->open($task)) {
                $this->deadlineOffer = ['task' => $task->id, 'title' => $task->title, 'set' => null, 'label' => null];
            } elseif (! $important && ($this->deadlineOffer['task'] ?? null) === $task->id) {
                $this->deadlineOffer = null;
            }
        });
    }

    /** One of the answers to „Bis wann?" (today, tomorrow, week): a soft deadline for the marked task. */
    public function chooseDeadline(string $choice): void
    {
        $offer = $this->deadlineOffer;
        $date = $this->deadlineChoices[$choice] ?? null;
        if ($offer === null || $offer['set'] !== null || $date === null) {
            return;
        }

        $this->notice = null;
        try {
            $saved = app(DeadlineOffer::class)->choose($this->user, $offer['task'], $date);
        } catch (ModelNotFoundException) {
            $saved = null;
        }

        $this->deadlineOffer = $saved ? [...$offer, 'set' => $date, 'label' => DayLabel::for($date, UserClock::now($this->user, $this->now))] : null;
        $this->notice = match ($saved) {
            true => null,
            false => __('shell.important.when.has_date'),
            null => __('shell.errors.task_gone'),
        };
        $this->fresh();
    }

    /** "Ohne Datum", Escape, or the offer timed out: nothing is written, and the task is not asked again. */
    public function dismissDeadline(): void
    {
        $this->deadlineOffer = null;
        $this->fresh();
    }

    /** Undo of the answer: the task has no date again. */
    public function undoDeadline(): void
    {
        $offer = $this->deadlineOffer;
        if ($offer === null || $offer['set'] === null) {
            return;
        }

        $this->deadlineOffer = null;
        try {
            $this->notice = app(DeadlineOffer::class)->undo($this->user, $offer['task'], $offer['set'])
                ? __('shell.important.when.undone')
                : __('shell.important.when.undo_changed');
        } catch (ModelNotFoundException) {
            $this->notice = __('shell.errors.task_gone');
        }
        $this->fresh();
    }

    /**
     * Drop of a card or row (action `reorder`, step 4.8, C31): the new order of one container, a
     * column or the „Wichtig" band. The entries swap the places they already hold (BoardOrder::place),
     * so the other columns keep their order. Refs are "task:1", "project:2", "group:3".
     *
     * @param  list<string>  $refs
     */
    public function reorder(array $refs): void
    {
        $this->notice = null;
        $refs = array_slice(array_values($refs), 0, self::LIST_LIMIT * 4);

        // The cards on show swap places among themselves; the resting ones follow them, so a drop never
        // changes which cards are awake (a resting card must not end up between two cards on show).
        if (collect($refs)->contains(fn ($ref) => is_string($ref) && preg_match('/^(project|group):/', $ref) === 1)) {
            $refs = [...$refs, ...$this->cards->filter(fn (Bundle $b) => $b->resting)->map(fn (Bundle $b) => $b->ref())->all()];
        }

        $this->guard(fn () => app(BoardOrder::class)->place($this->user, $refs));
    }

    /** "Nach oben holen" (step 4.8, C29): a resting card goes to the top of the board and wakes up. */
    public function wake(string $ref): void
    {
        $this->notice = null;
        $this->guard(fn () => app(BoardOrder::class)->toTop($this->user, $ref));
    }

    public function shrink(int $taskId): void
    {
        $this->notice = null;
        $this->guard(function () use ($taskId) {
            $original = Task::forUser($this->user)->active()->findOrFail($taskId);
            $before = $original->effectiveSize();
            $stored = $original->getRawOriginal('size');
            $task = app(CrunchDecisions::class)->shrink($this->user, $taskId);
            $after = $task->effectiveSize();

            $this->notice = $after === $before
                ? __('shell.cannot_shrink')
                : __('shell.shrunk', ['size' => __('shell.sizes.'.$after->value)]);
            $this->shrinkUndo = $after === $before ? null : ['id' => $task->id, 'size' => $stored, 'notice' => $this->notice];
        });
    }

    /** „Rückgängig“ on the „Kleiner einstufen“ notice: the size it had before. */
    public function undoShrink(): void
    {
        $undo = $this->shrinkUndo;
        $this->shrinkUndo = null;
        $task = $undo === null ? null : Task::forUser($this->user)->active()->whereKey($undo['id'])->first();

        if ($task === null) {
            $this->notice = __('shell.errors.task_gone');
        } else {
            $task->update(['size' => $undo['size']]);
            $this->notice = __('shell.shrink_undone', ['size' => __('shell.sizes.'.$task->fresh()->effectiveSize()->value)]);
        }

        $this->fresh();
    }

    public function done(): void
    {
        $this->notice = null;
        $taskId = $this->session->taskId;
        if ($taskId === null) {
            $this->sessionGone();

            return;
        }

        $title = $this->sessionTask?->title;
        $this->guard(fn () => app(FocusSession::class)->done($this->user, $taskId, CarbonImmutable::now()));

        if ($this->notice !== null || $title === null) {
            return;
        }

        // O11: Fertig is undoable like everything else (CONVENTIONS 7).
        $this->undoDoneId = $taskId;
        $this->notice = __('shell.done_notice', ['title' => Str::limit($title, 60)]);

        // Battery "Leer": a big next task does not start by itself (O15); say why the session ended.
        if ($this->session->phase === Phase::Idle && $this->suggestion->battery === Battery::Low && $this->suggestion->hasPick()) {
            $this->notice .= ' '.__('shell.battery_held');
        }
        $this->undoNotice = $this->notice;
    }

    /** "Rückgängig" on the Fertig notice: the task comes back open, in the list it came from. */
    public function undoDone(): void
    {
        $task = $this->undoDoneId === null ? null : Task::forUser($this->user)->where('is_completed', true)->whereKey($this->undoDoneId)->first();
        $this->undoDoneId = null;

        if ($task === null) {
            $this->notice = __('shell.errors.task_gone');
        } else {
            TaskMutator::applyUpdate($task, $this->user, ['is_completed' => false]);
            $this->notice = __('shell.done_undone', ['title' => Str::limit($task->title, 60)]);

            // Step focus-flex: inside the same session it is the current task again; what followed goes back on top of the plan.
            $state = app(FocusSession::class)->current($this->user);
            if ($state->phase !== Phase::Idle && $state->taskId !== $task->id) {
                app(FocusSession::class)->switchTo($this->user, $task->id, CarbonImmutable::now());
            }
        }

        $this->fresh();
    }

    public function pause(): void
    {
        if ($this->sessionGone()) {
            return;
        }

        app(FocusSession::class)->pause($this->user, CarbonImmutable::now());
        $this->fresh();
    }

    public function resume(): void
    {
        if ($this->sessionGone()) {
            return;
        }

        app(FocusSession::class)->resume($this->user, CarbonImmutable::now());
        $this->fresh();
    }

    public function stop(): void
    {
        $this->notice = null;
        // Persona review (R0a, R1, R3): „Session beenden“ ended without a word. Say what happened to the task begun.
        $idle = $this->session->phase === Phase::Idle;
        $title = $idle ? null : $this->sessionTask?->title;
        $record = app(FocusSession::class)->stopForUndo($this->user, CarbonImmutable::now());
        $this->fresh();
        $this->notice = $title === null ? __('shell.session.stopped_plain') : __('shell.session.stopped', ['title' => Str::limit($title, 60)]);
        // Decision 2: ended by mistake? „Rückgängig“ lets it run on, nothing lost.
        $this->stopUndo = $idle ? null : ['record' => $record, 'notice' => $this->notice, 'title' => $title];
        $this->dispatch('shell-peek-close');
    }

    /** Decision 2: the session just ended runs on (FocusSession::undoStop), or says why it cannot. */
    public function undoStop(): void
    {
        $undo = $this->stopUndo;
        $this->stopUndo = null;
        if ($undo === null) {
            return;
        }

        $ran = app(FocusSession::class)->undoStop($this->user, $undo['record'], CarbonImmutable::now());
        $this->fresh();
        // R2: a session ended while paused comes back paused; say so instead of „läuft weiter“.
        $paused = $ran && app(FocusSession::class)->current($this->user, CarbonImmutable::now())->isPaused();
        $this->notice = __($ran ? ($paused ? 'shell.session.stop_undone_paused' : 'shell.session.stop_undone') : 'shell.session.stop_undo_gone');
    }

    /** A capture landed or the sort moved something: render the lists again. */
    #[On('capture-saved')]
    #[On('inbox-changed')]
    #[On('crunch-changed')]
    #[On('items-changed')]
    public function listsChanged(): void
    {
        $this->fresh();
    }

    /** Called by the timer island when a phase ran out: the server moves the state on. */
    public function tick(): void
    {
        // Nothing to do: every render reads the current state with elapsed time applied.
    }

    /**
     * A tab that still shows a session the other tab or device already ended (step 3.6): say so
     * instead of letting the view change under the click without a word.
     */
    private function sessionGone(): bool
    {
        if ($this->session->phase !== Phase::Idle) {
            return false;
        }

        $this->notice = __('shell.errors.session_gone');
        $this->fresh();

        return true;
    }

    private function guard(callable $action): void
    {
        try {
            $action();
        } catch (ModelNotFoundException) {
            $this->notice = __('shell.errors.task_gone');
        }

        $this->fresh();
    }

    /** Drop this request's cached reads, so the render after an action shows the new state. */
    private function fresh(): void
    {
        foreach (['now', 'planning', 'session', 'suggestion', 'todoSession', 'cards', 'bundles', 'resting', 'loose', 'band', 'lists', 'entries', 'counts', 'important', 'sessionTask', 'nextInSession', 'timer', 'doneToday', 'timeline', 'resetStage', 'resetTimer', 'idea', 'crunch', 'deadlineChoices', 'sessionPlan', 'focusClock', 'planPickable', 'blockerOptions', 'dueSoon'] as $computed) {
            unset($this->{$computed});
        }
    }

    public function render(): View
    {
        return view('livewire.shell.board', [
            'mode' => $this->inSession() ? 'session' : 'board',
        ])->title(__('shell.nav.board').' · nothing-to-do');
    }
}
