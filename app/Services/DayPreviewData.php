<?php

namespace App\Services;

use App\Models\AgendaEntry;
use App\Models\Project;
use App\Models\Reminder;
use App\Models\ScheduleEvent;
use App\Models\Task;
use App\Models\User;

/**
 * Read-only aggregation for the Tagesüberblick (App\Livewire\DayPreview).
 *
 * Deliberately a new, standalone service rather than reusing TaskBoard's or
 * Schedule's own computed properties: those hang off each component's own
 * live state (current week, current list, current list-concept board
 * shape), while this reads "today" flat and once, the same simplification
 * TaskSuggestor/DayPlanner and the MCP server's get_board already make.
 *
 * Every read here is concept-agnostic (ignores `tasks.list`, matching
 * ListConcepts::for() being irrelevant to "what's flagged for today") and
 * module-aware (App\Services\AppModules is the single gate the rest of the
 * app already uses — a hidden module's tile simply isn't returned).
 */
class DayPreviewData
{
    /** How many schedule blocks the Liste card shows before collapsing to "+N weitere". */
    public const SCHEDULE_CAP = 4;

    /** How many rows the Nicht-vergessen tile shows before collapsing. */
    public const LIST_CAP = 3;

    /**
     * @return array{visible: bool, blocks: list<array{title: string, time: string, token: string}>, hasMore: bool, moreCount: int}
     */
    public static function schedule(User $user): array
    {
        if (! AppModules::isVisible($user, 'schedule')) {
            return ['visible' => false, 'blocks' => [], 'hasMore' => false, 'moreCount' => 0];
        }

        $events = ScheduleEvent::query()
            ->forUser($user)
            ->visible()
            ->forDay($user->localToday())
            ->ordered()
            ->get();

        $blocks = $events->take(self::SCHEDULE_CAP)->map(fn (ScheduleEvent $event) => [
            'title' => $event->displayTitle(),
            'time' => "{$event->start_time}–{$event->end_time}",
            'token' => $event->colorToken(),
        ])->all();

        return [
            'visible' => true,
            'blocks' => $blocks,
            'hasMore' => $events->count() > self::SCHEDULE_CAP,
            'moreCount' => max(0, $events->count() - self::SCHEDULE_CAP),
        ];
    }

    /**
     * Overdue + due-today + due-soon, merging Task deadlines with Agenda
     * homework/exams — the same two sources Schedule::deadlineItems() already
     * merges for the Zeitplan's all-day strip, simplified here to real dates
     * only (no preview-offset lookahead, that's a Zeitplan-specific concept).
     *
     * Uncapped: the tile shows the number, the sheet behind it shows every row.
     * The two id lists keep what was just ticked off on the page listed (struck
     * through), so a mis-tap can be undone where it happened.
     *
     * @param  list<int>  $keepTaskIds
     * @param  list<int>  $keepAgendaIds
     * @return array{count: int, overdue: int, items: list<array{id: int, kind: string, title: string, tag: string, bucket: string, done: bool, canToday: bool, canTomorrow: bool}>}
     */
    public static function due(User $user, array $keepTaskIds = [], array $keepAgendaIds = []): array
    {
        $today = $user->localToday();
        $soonCutoff = $today->copy()->addDays(Task::URGENCY_DAYS);
        $bucketFor = fn ($date) => $date->toDateString() < $today->toDateString()
            ? 'overdue'
            : ($date->toDateString() === $today->toDateString() ? 'today' : 'soon');
        $items = collect();

        Task::query()->forUser($user)
            ->where(fn ($q) => $q->where('is_completed', false)->orWhereIn('id', $keepTaskIds))
            ->where(fn ($q) => $q->whereNotNull('deadline')->orWhereNotNull('due_date'))
            ->get()
            ->each(function (Task $task) use ($items, $soonCutoff, $bucketFor) {
                $date = $task->effectiveDate();

                if ($date === null || $date->greaterThan($soonCutoff)) {
                    return;
                }

                $bucket = $bucketFor($date);

                $items->push([
                    'id' => $task->id,
                    'kind' => 'task',
                    'title' => $task->title,
                    'tag' => $task->effectiveDateLabel(),
                    'bucket' => $bucket,
                    'done' => $task->is_completed,
                    // A project's task lives on its project page, never in "Heute".
                    'canToday' => ! $task->is_completed && ! $task->is_today && ! $task->isInProject(),
                    // Only a soft Wunschtermin moves; a hard deadline is not ours to push.
                    'canTomorrow' => ! $task->is_completed && $task->deadline === null && $bucket !== 'soon',
                    'sortDate' => $date,
                ]);
            });

        if (AppModules::isVisible($user, 'agenda')) {
            AgendaEntry::query()->visibleTo($user)->withCompletionState($user)
                ->where(fn ($q) => $q->where(fn ($open) => $open->openFor($user))->orWhereIn('id', $keepAgendaIds))
                ->get()
                ->each(function (AgendaEntry $entry) use ($items, $soonCutoff, $bucketFor, $user) {
                    if ($entry->date->greaterThan($soonCutoff)) {
                        return;
                    }

                    $items->push([
                        'id' => $entry->id,
                        'kind' => 'agenda',
                        'title' => $entry->title,
                        'tag' => $entry->subject.' · '.$entry->dateLabel(),
                        'bucket' => $bucketFor($entry->date),
                        'done' => $entry->isDoneFor($user),
                        'canToday' => false,
                        'canTomorrow' => false,
                        'sortDate' => $entry->date,
                    ]);
                });
        }

        $bucketRank = ['overdue' => 0, 'today' => 1, 'soon' => 2];
        $sorted = $items->sort(function (array $a, array $b) use ($bucketRank) {
            return $bucketRank[$a['bucket']] <=> $bucketRank[$b['bucket']]
                ?: $a['sortDate']->timestamp <=> $b['sortDate']->timestamp
                ?: $a['id'] <=> $b['id'];
        })->values();

        $open = $sorted->where('done', false);

        return [
            'count' => $open->count(),
            'overdue' => $open->where('bucket', 'overdue')->count(),
            'items' => $sorted->map(fn (array $i) => \Illuminate\Support\Arr::except($i, 'sortDate'))->all(),
        ];
    }

    /**
     * Everything flagged "Heute": the open tasks plus those already ticked off
     * today, so the card shows the day filling up instead of rows vanishing.
     *
     * @return array{count: int, items: list<array{id: int, title: string, done: bool}>}
     */
    public static function todayTasks(User $user): array
    {
        $tasks = Task::query()->forUser($user)->onBoard()
            ->where('is_today', true)
            ->where(fn ($q) => $q->where('is_completed', false)
                ->orWhereDate('today_date', $user->localToday()->toDateString()))
            ->boardOrdered()
            ->get();

        return [
            'count' => $tasks->where('is_completed', false)->count(),
            'items' => $tasks->map(fn (Task $t) => ['id' => $t->id, 'title' => $t->title, 'done' => $t->is_completed])->values()->all(),
        ];
    }

    /**
     * Null (tile hidden entirely) when the module is off or nothing's due
     * soon — the same "zero footprint when empty" rule every other optional
     * dashboard card in this app already follows.
     *
     * @param  list<int>  $keepIds  ticked off on the page just now, kept listed
     * @return array{count: int, items: list<array{id: int, title: string, tag: string, done: bool}>}|null
     */
    public static function agenda(User $user, array $keepIds = []): ?array
    {
        if (! AppModules::isVisible($user, 'agenda')) {
            return null;
        }

        $open = AgendaEntry::homeworkPreviewFor($user);
        $ticked = AgendaEntry::query()->visibleTo($user)->ofType('homework')->whereIn('id', $keepIds)->ordered()->get()
            ->reject(fn (AgendaEntry $e) => $open->contains('id', $e->id))
            ->filter(fn (AgendaEntry $e) => $e->isDoneFor($user));

        if ($open->isEmpty() && $ticked->isEmpty()) {
            return null;
        }

        $row = fn (bool $done) => fn (AgendaEntry $e) => [
            'id' => $e->id,
            'title' => $e->title,
            'tag' => $e->subject.' · '.$e->dateLabel(),
            'done' => $done,
        ];

        return [
            'count' => $open->count(),
            'items' => [...$open->map($row(false))->all(), ...$ticked->map($row(true))->values()->all()],
        ];
    }

    /**
     * Only offered when today has no is_today tasks — a deliberately simple
     * trigger (see the plan's GERATEN note: a real free-time-capacity check
     * would need the Planer's per-day capacity concept, more moving parts
     * than a first version needs) — and only when the crafts module is on
     * and at least one open idea exists.
     *
     * @return array{title: string, note: ?string}|null
     */
    public static function craftIdea(User $user, bool $todayIsEmpty): ?array
    {
        if (! $todayIsEmpty || ! AppModules::isVisible($user, 'crafts')) {
            return null;
        }

        $idea = $user->craftIdeas()->open()->inRandomOrder()->first();

        return $idea === null ? null : ['title' => $idea->title, 'note' => $idea->where_to_begin];
    }

    /** How many roadmap nodes (done + current + upcoming combined) the emergency card draws at most. */
    public const ROADMAP_CAP = 8;

    /**
     * Null when no emergency project is active. `nodes` is one ordered list —
     * real completed tasks (by completed_at, so a genuine sequence, not an
     * anonymous count) followed by the real remaining active tasks — each
     * tagged `done`/`current`/`upcoming`. A project with more history than
     * ROADMAP_CAP allows collapses its oldest done nodes behind one leading
     * `overflow` node rather than fabricating or dropping data silently.
     *
     * @return array{projectName: string, done: int, total: int, nodes: list<array{kind: string, title?: string, count?: int}>}|null
     */
    public static function emergency(User $user): ?array
    {
        if (! $user->isInEmergencyMode()) {
            return null;
        }

        /** @var Project|null $project */
        $project = $user->projects()->find($user->emergency_project_id);

        if ($project === null) {
            return null;
        }

        $doneTasks = $project->tasks()->where('is_completed', true)->orderBy('completed_at')->get();
        $active = $project->activeTasks;
        $doneCount = $doneTasks->count();
        $total = $doneCount + $active->count();

        $upcoming = $active->take(self::ROADMAP_CAP);
        $doneShown = max(0, min($doneCount, self::ROADMAP_CAP - $upcoming->count()));
        $doneOverflow = $doneCount - $doneShown;

        $nodes = collect();

        if ($doneOverflow > 0) {
            $nodes->push(['kind' => 'overflow', 'count' => $doneOverflow]);
        }

        foreach ($doneTasks->slice(-$doneShown) as $task) {
            $nodes->push(['kind' => 'done', 'title' => $task->title]);
        }

        foreach ($upcoming->values() as $i => $task) {
            $nodes->push(['kind' => $i === 0 ? 'current' : 'upcoming', 'title' => $task->title]);
        }

        return [
            'projectName' => $project->name,
            'done' => $doneCount,
            'total' => $total,
            'nodes' => $nodes->all(),
        ];
    }

    /** @return array{today: int, goal: int} */
    public static function goal(User $user): array
    {
        return [
            'today' => ProgressStats::todayCount($user),
            'goal' => $user->dailyTaskGoal(),
        ];
    }

    /**
     * "Nicht vergessen": the open reminders for today and tomorrow — what the tile shows. Null (no tile
     * at all) when there are none, like every other optional tile.
     *
     * @return array{count: int, items: list<array{title: string, when: string}>, hasMore: bool, moreCount: int}|null
     */
    public static function reminders(User $user): ?array
    {
        $today = $user->localToday();

        $rows = Reminder::forUser($user)->open()
            ->whereDate('remind_on', '>=', $today->toDateString())
            ->whereDate('remind_on', '<=', $today->copy()->addDay()->toDateString())
            ->chronological()
            ->get();

        if ($rows->isEmpty()) {
            return null;
        }

        return [
            'count' => $rows->count(),
            'items' => $rows->take(self::LIST_CAP)->map(fn (Reminder $r) => ['title' => $r->title, 'when' => $r->dateLabel($today)])->values()->all(),
            'hasMore' => $rows->count() > self::LIST_CAP,
            'moreCount' => max(0, $rows->count() - self::LIST_CAP),
        ];
    }

    /**
     * A short, live summary for the morning push notification (see
     * App\Console\Commands\SendDayPreviewNotifications) — never a static
     * config string, since "how many tasks/terms today" is the entire point.
     * Reuses the exact same reads the page itself renders from, so the
     * notification body can never drift from what opening the page shows.
     */
    public static function notificationSummary(User $user): string
    {
        $today = self::todayTasks($user);
        $schedule = self::schedule($user);
        $due = self::due($user);

        $parts = [];

        if ($today['count'] > 0) {
            $parts[] = $today['count'] === 1 ? '1 Aufgabe für heute' : "{$today['count']} Aufgaben für heute";
        }

        if ($schedule['visible']) {
            $blockCount = count($schedule['blocks']) + $schedule['moreCount'];

            if ($blockCount > 0) {
                $parts[] = $blockCount === 1 ? '1 Termin' : "{$blockCount} Termine";
            }
        }

        if ($due['count'] > 0) {
            $parts[] = $due['count'] === 1 ? '1 Aufgabe fällig' : "{$due['count']} Aufgaben fällig";
        }

        $reminders = Reminder::forUser($user)->open()->on($user->localToday())->count();

        if ($reminders > 0) {
            $parts[] = $reminders === 1 ? '1 Sache nicht vergessen' : "{$reminders} Sachen nicht vergessen";
        }

        if ($parts === []) {
            return 'Nichts Dringendes — ein ruhiger Tag.';
        }

        return implode(', ', $parts).'.';
    }
}
