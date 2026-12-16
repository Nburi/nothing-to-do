<?php

namespace App\Services\Planning;

use App\Models\Evening;
use App\Models\Task;
use App\Models\User;
use App\Planning\Battery;
use App\Planning\Block;
use App\Planning\Category;
use App\Planning\Pick\Pick;
use App\Planning\Pick\PickCandidate;
use App\Planning\Pick\PickEngine;
use App\Planning\Pick\Reason;
use App\Planning\Pick\TodoBundler;
use App\Planning\Rhythm;
use App\Planning\SessionSlot;
use App\Planning\Size;
use App\Services\Projects\NextSteps;
use App\Support\UserClock;
use Carbon\CarbonImmutable;

/**
 * Refactor step 1.3: the pick engine wired to a user's tasks, week plan and
 * evening (R1, R5, R10; risks F3, F4).
 *
 * - Candidates are the user's open To-dos and Tasks. Inbox and Later are never
 *   suggested as work (Later comes back only as a free-time idea, step 3.4).
 * - Only inside a pomodoro block is work suggested; its category filters the
 *   areas. Outside, the board learns when the next block begins instead
 *   (REQUIREMENTS § 3.7, A19). See PlanningContext for E1 and E2.
 * - The battery and the "Another" skips live on tonight's Evening row. Skips
 *   are the swap log of risk F3. When every candidate was skipped, "Another"
 *   starts over at the top instead of running dry.
 * - Inside a running session the next task after Done comes from the same
 *   ranking (nextInSession); outside blocks the user chose to work, so there
 *   is no area filter then.
 *
 * - Projects and groups (step 4.3): only the steps their card shows may be
 *   suggested; the steps waiting on the Projekte page are excluded (NextSteps).
 *
 * - To-do session (2026-11-24): the loose To-dos are bundled into one 25 minute session
 *   (todoSession). Inside a session, after a To-do the next pick stays a To-do (nextInSession).
 *   Both rank at Okay: deadline work first, then „Wichtig", then the board order.
 *
 * Reads never write, except the two explicit actions (battery, Another).
 */
final class Suggestions
{
    /** Step focus-flex: at most this many tasks are planned into a work session at its start. */
    public const MAX_PLAN_ITEMS = 8;

    /** Less room than this is not worth planning another task into. */
    public const MIN_FILL_MINUTES = 5;

    public function __construct(
        private readonly WeekPlanReader $reader = new WeekPlanReader,
        private readonly PickEngine $engine = new PickEngine,
        private readonly TodoBundler $bundler = new TodoBundler,
    ) {}

    /** @param  PlanningContext|null  $context  a read of the plan the caller already has (the board builds one per render) */
    public function current(User $user, ?CarbonImmutable $now = null, ?PlanningContext $context = null): Suggestion
    {
        $context ??= PlanningContext::for($user, $now, $this->reader);

        return $this->suggest($context, $this->evening($user, $context->today));
    }

    private function suggest(PlanningContext $context, ?Evening $evening): Suggestion
    {
        $battery = $evening?->batteryLevel() ?? Battery::Okay;

        if ($context->category === null) {
            return new Suggestion(SuggestionStatus::OutsideBlocks, $battery, nextBlockAt: $context->nextBlockAt);
        }

        $all = $this->rank($context, $battery, []);
        $picks = $this->rank($context, $battery, $evening?->skippedTaskIds() ?? []);
        $picks = $picks === [] ? $all : $picks;

        if ($picks === []) {
            return new Suggestion(SuggestionStatus::Empty, $battery, categoryId: $context->category->id, nextBlockAt: $context->nextBlockAt);
        }

        return $this->suggestion($picks[0], $context, $battery, count($all) - 1);
    }

    /**
     * The To-do session: the most urgent loose To-dos that fit into 25 minutes, in the order they
     * are worked. Not tied to a block or the battery: it is what the board offers as one card.
     */
    public function todoSession(User $user, ?CarbonImmutable $now = null, ?PlanningContext $context = null): TodoSession
    {
        $context ??= PlanningContext::for($user, $now, $this->reader);
        $all = $this->rank($context, Battery::Okay, [], todosOnly: true);
        $picks = $this->bundler->bundle($all);

        return new TodoSession(
            collect($picks)->map(fn (Pick $p) => $context->tasks[$p->taskId])->values(),
            $picks,
            count($all) - count($picks),
            $this->blockPlan($context),
        );
    }

    /**
     * What the engine would work in the rest of today's work block (the one running, else the next one
     * today): its ranking, filled session after session into the block's slots. Null when no work block
     * is left today. Same area rules, link and hidden steps as the pick; the battery is left out (Okay),
     * so the list does not jump when tonight's question is answered.
     */
    private function blockPlan(PlanningContext $context): ?BlockPlan
    {
        $ahead = array_values(array_filter($context->slots[$context->today] ?? [], fn (SessionSlot $s) => $s->end->getTimestamp() > $context->now->getTimestamp()));
        $category = $ahead === [] ? null : ($context->categories[$ahead[0]->categoryId] ?? null);
        if ($category === null) {
            return null;
        }

        $block = collect($context->blocks[$context->today] ?? [])->first(fn (Block $b) => $b->categoryId === $category->id
            && $b->start->getTimestamp() <= $ahead[0]->start->getTimestamp() && $ahead[0]->end->getTimestamp() <= $b->end->getTimestamp());
        $slots = array_values(array_filter($ahead, fn (SessionSlot $s) => $s->categoryId === $category->id
            && ($block === null || ($block->start->getTimestamp() <= $s->start->getTimestamp() && $s->end->getTimestamp() <= $block->end->getTimestamp()))));

        $remaining = $this->rank($context, Battery::Okay, [], category: $category);
        $sessions = [];
        for ($i = 0; $remaining !== [] && $i < count($slots);) {
            $bundle = $this->bundler->bundle($remaining);
            $ids = array_map(fn (Pick $p) => $p->taskId, $bundle);
            // A long task is shown with the minutes that fit into this block, not its whole size (round 4:
            // "2 Aufgaben · 100 min" under a one hour block).
            $room = (count($slots) - $i) * (new Rhythm)->workMinutes;
            $sessions[] = [
                'start' => $slots[$i]->start,
                'rows' => array_map(fn (Pick $p) => ['task' => $context->tasks[$p->taskId], 'minutes' => min($p->minutes, $room)], $bundle),
            ];
            $i += $this->bundler->slotsOf($bundle);
            $remaining = array_values(array_filter($remaining, fn (Pick $p) => ! in_array($p->taskId, $ids, true)));
        }

        return new BlockPlan(
            $category->name,
            $block->start ?? $slots[0]->start,
            $block->end ?? $slots[count($slots) - 1]->end,
            $slots[0]->start->getTimestamp() <= $context->now->getTimestamp(),
            $sessions,
            count($remaining),
        );
    }

    /** "Another": skip tonight's current pick and show the next one. */
    public function another(User $user, ?CarbonImmutable $now = null): Suggestion
    {
        // One read of the plan: skipping changes the evening, not the tasks or the week.
        $context = PlanningContext::for($user, $now, $this->reader);
        $current = $this->suggest($context, $this->evening($user, $context->today));
        if (! $current->hasPick()) {
            return $current;
        }

        $evening = $this->eveningForWrite($user, $context->today);
        $skipped = array_values(array_unique([...$evening->skippedTaskIds(), $current->pick->taskId]));

        if ($this->rank($context, $evening->batteryLevel(), $skipped) === []) {
            $skipped = []; // everything was skipped once: start over at the top
        }

        $evening->update(['skipped_task_ids' => $skipped]);

        return $this->suggest($context, $evening);
    }

    /** The battery check-in (G4). Null = skipped, which counts as Okay. */
    public function setBattery(User $user, ?Battery $battery, ?CarbonImmutable $now = null): Suggestion
    {
        $today = UserClock::now($user, $now)->toDateString();
        // Any answer (the chip or the question after the reset) means tonight's question is done (G4).
        $this->eveningForWrite($user, $today)->update(['battery' => $battery?->value, 'battery_asked_at' => $now ?? CarbonImmutable::now()]);

        return $this->current($user, $now);
    }

    /**
     * The task that follows $afterTaskId inside a running session, or null when there is none.
     *
     * @param  list<int>  $taken  tasks this work session already had or took out (step focus-flex): not handed out again
     */
    public function nextInSession(User $user, int $afterTaskId, ?CarbonImmutable $now = null, array $taken = []): ?int
    {
        // A free-time idea started with "Jetzt machen" (step 3.4) never leads into work:
        // free time is not filled by the app (R6, CONVENTIONS 12). Done ends the session.
        if (Task::forUser($user)->whereKey($afterTaskId)->value('list') === Task::LATER) {
            return null;
        }

        $context = PlanningContext::for($user, $now, $this->reader);
        $evening = $this->evening($user, $context->today);
        $battery = $evening?->batteryLevel() ?? Battery::Okay;

        $exclude = [$afterTaskId, ...$taken, ...($evening?->skippedTaskIds() ?? [])];

        // To-do session: after a To-do the next pick stays a To-do. FocusSession ends the session
        // (break) once less than five minutes are left, so the 25 minutes are what stops it.
        if ($context->tasks->get($afterTaskId)?->list === 'todos') {
            $todos = $this->rank($context, Battery::Okay, $exclude, todosOnly: true);
            $todos = $todos === [] ? $this->rank($context, Battery::Okay, [$afterTaskId, ...$taken], todosOnly: true) : $todos;
            if ($todos !== []) {
                return $todos[0]->taskId;
            }
        }

        $picks = $this->rank($context, $battery, $exclude);
        $picks = $picks === [] ? $this->rank($context, $battery, [$afterTaskId, ...$taken]) : $picks;

        $next = $picks[0] ?? null;

        // A tired evening (battery "Leer") must not roll into the big thing by itself (O15, R1 to R3):
        // only a small step carries on inside the session, the big one waits on the board for a tap.
        if ($next !== null && $battery === Battery::Low && ! $next->shrunk && in_array($context->tasks[$next->taskId]->effectiveSize(), [Size::Long, Size::Block], true)) {
            return null;
        }

        return $next?->taskId;
    }

    /**
     * The plan of a work session (step focus-flex): what the engine would work after $afterTaskId, in the order
     * nextInSession() would hand it out, until $roomMinutes of work are planned. The same rules as Done:
     * after a To-do the To-dos come first, a free-time idea leads into nothing, a tired evening does not roll
     * into a big task, set-aside tasks stay out. A task bigger than the room left is skipped, unless nothing
     * fits yet: then it comes with the minutes that fit ("2 Aufgaben · 100 min" under a one hour block, round 4).
     *
     * @param  list<int>  $taken  ids already in the session (current, planned, taken out, done)
     * @return array{plan: list<int>, minutes: array<int, int>}
     */
    public function fillSession(User $user, int $afterTaskId, int $roomMinutes, array $taken = [], ?CarbonImmutable $now = null, ?PlanningContext $context = null): array
    {
        $plan = [];
        $minutes = [];
        if ($roomMinutes < self::MIN_FILL_MINUTES || Task::forUser($user)->whereKey($afterTaskId)->value('list') === Task::LATER) {
            return ['plan' => $plan, 'minutes' => $minutes];
        }

        $context ??= PlanningContext::for($user, $now, $this->reader);
        $battery = $this->evening($user, $context->today)?->batteryLevel() ?? Battery::Okay;
        $exclude = [$afterTaskId, ...$taken];

        $ranked = [];
        if ($context->tasks->get($afterTaskId)?->list === 'todos') {
            $ranked = $this->rank($context, Battery::Okay, $exclude, todosOnly: true);
        }
        $ranked = [...$ranked, ...$this->rank($context, $battery, $exclude)];

        $left = $roomMinutes;
        foreach (array_slice($ranked, 0, 40) as $pick) {
            if ($left < self::MIN_FILL_MINUTES || count($plan) >= self::MAX_PLAN_ITEMS) {
                break;
            }
            if (in_array($pick->taskId, $plan, true)) {
                continue;
            }
            $big = in_array($context->tasks[$pick->taskId]->effectiveSize(), [Size::Long, Size::Block], true);
            if ($battery === Battery::Low && $big && ! $pick->shrunk) {
                continue;
            }
            if ($pick->minutes > $left && $plan !== []) {
                continue;
            }

            $plan[] = $pick->taskId;
            $minutes[$pick->taskId] = max(self::MIN_FILL_MINUTES, min($pick->minutes, $left));
            $left -= $minutes[$pick->taskId];
        }

        return ['plan' => $plan, 'minutes' => $minutes];
    }

    /**
     * @param  bool  $todosOnly  only loose To-dos: project and group steps live in their own cards
     * @return list<Pick>
     */
    private function rank(PlanningContext $context, Battery $battery, array $exclude, bool $todosOnly = false, ?Category $category = null): array
    {
        $hidden = $context->hiddenStepIds();
        $candidates = $todosOnly
            ? array_values(array_filter($context->candidates, function (PickCandidate $c) use ($context) {
                $task = $context->tasks[$c->id()];

                return $task->list === 'todos' && $task->project_id === null && $task->group_id === null;
            }))
            : $context->candidates;

        return $this->engine->rank($candidates, $battery, $category ?? $context->category, $context->startBy(), $context->today, [...$exclude, ...$hidden, ...$context->setAsideIds()]);
    }

    private function suggestion(Pick $pick, PlanningContext $context, Battery $battery, int $alternatives): Suggestion
    {
        /** @var Task $task */
        $task = $context->tasks[$pick->taskId];

        return new Suggestion(
            SuggestionStatus::Pick,
            $battery,
            $pick,
            $task,
            self::startWith($task),
            $this->why($pick, $context->now),
            $context->category?->id,
            $context->nextBlockAt,
            max(0, $alternatives),
        );
    }

    /** "Start with: …": the task's first step, else the first open checklist line of its notes. */
    public static function startWith(Task $task): ?string
    {
        $step = trim((string) $task->first_step);
        if ($step !== '') {
            return $step;
        }

        if (preg_match('/^\s*[-*] \[ \] (.+)$/m', (string) $task->notes, $m)) {
            return trim(str_replace(['**', '++', '*'], '', $m[1])) ?: null;
        }

        return null;
    }

    private function why(Pick $pick, CarbonImmutable $now): string
    {
        $key = match (true) {
            $pick->reason === Reason::Unblocks && $pick->deadline !== null => $pick->deadlineIsHard ? 'unblocks_deadline' : 'unblocks_soft',
            default => $pick->reason->value,
        };

        return __('pick.why.'.$key, [
            'deadline' => $pick->deadline === null ? '' : DayLabel::for($pick->deadline, $now),
            'minutes' => $pick->minutes,
        ]);
    }

    private function evening(User $user, string $date): ?Evening
    {
        return Evening::for($user, $date);
    }

    private function eveningForWrite(User $user, string $date): Evening
    {
        return Evening::forWrite($user, $date);
    }
}
