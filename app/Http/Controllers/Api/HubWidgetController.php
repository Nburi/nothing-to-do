<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Hub\HubReporter;
use App\Models\Task;
use App\Services\Planning\Capture;
use App\Services\Planning\DueSoon;
use App\Services\Planning\ItemEditor;
use App\Services\Planning\ItemLocked;
use App\Support\UserClock;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Step family: the three widgets of nothing-to-do on the hub's dashboard (docs/family.md 6.1). Data only, never markup
 * (K5); the hub draws them. Every call is the person the hub's JWT names (RequireHubUserToken + `hub`).
 *
 * - `deadlines` (agenda): open tasks whose deadline binds in the next 14 days, overdue first ("Demnächst fällig").
 * - `today` (checklist): what is on for today: the open To-dos and every task due today or overdue, ticked off right
 *   in the widget (PUT …/today/{id}/done, undoable); what was ticked off today stays in the list, checked.
 * - `capture` (form): one sentence into the Inbox; the app sorts it later.
 * No streaks, no counts of the day (CONVENTIONS 11).
 */
class HubWidgetController extends Controller
{
    public const TODAY_LIMIT = 8;

    /** Hub family run: the widget looks two weeks ahead (an item due in 8 days was missing); the app's panel keeps 7. */
    public const DEADLINE_DAYS = DueSoon::DAYS;

    public const OPEN_LIMIT = 8;

    public function deadlines(Request $request, DueSoon $due): JsonResponse
    {
        $groups = $due->for($request->user(), days: self::DEADLINE_DAYS);
        $now = \App\Support\UserClock::now($request->user());
        $rows = collect($groups)->flatMap(fn (array $g) => $g['tasks']);

        return response()->json([
            'items' => $rows->take(12)->map(fn (array $r) => array_filter([
                'id' => (string) $r['task']->id,
                'title' => Str::limit($r['task']->title, 117),
                // Hub review: the same words as the app's row („muss bis Sa“ / „wäre schön bis Di 29.12.“).
                'subtitle' => Str::limit($this->deadlineText($r, $now).' · '.__('shell.lists.'.$r['task']->list), 117),
                'start' => $r['date'],
                'all_day' => true,
                'href' => url('/board?item='.$r['task']->id),
                'hub_link' => $r['task']->hub_link_id,
            ], fn ($v) => $v !== null))->values()->all(),
            'total' => $rows->count(),
        ]);
    }

    public function today(Request $request): JsonResponse
    {
        $rows = $this->todayTasks($request);

        return response()->json([
            'items' => $rows->take(self::TODAY_LIMIT)->map(fn (array $r) => array_filter([
                'id' => (string) $r['task']->id,
                'title' => Str::limit($r['task']->title, 117),
                'done' => (bool) $r['task']->is_completed,
                'meta' => $r['meta'],
                'tone' => $r['tone'],
                'href' => url('/board?item='.$r['task']->id),
                'hub_link' => $r['task']->hub_link_id,
            ], fn ($v) => $v !== null))->values()->all(),
            'total' => $rows->count(),
        ]);
    }

    /** Tick off (or, for "Rückgängig", open again) a task of the `today` widget. */
    public function toggle(Request $request, ItemEditor $items, int $task): JsonResponse
    {
        $done = $request->validate(['done' => ['required', 'boolean']])['done'];
        $user = $request->user();

        try {
            $changed = $done ? $items->complete($user, $task) : $items->reopen($user, $task);
        } catch (ItemLocked) {
            throw ValidationException::withMessages(['done' => __('family.widget.locked')]);
        }

        return response()->json([
            'toast' => Str::limit(__($done ? 'family.widget.done' : 'family.widget.reopened', ['title' => Str::limit($changed->title, 40)]), 117),
            'refresh' => ['today', 'deadlines', 'open'],
        ]);
    }

    /**
     * Hub family run: open To-Dos and Inbox items to tick off in the hub (the "Heute" card only shows what is marked
     * for today). Inbox first (unsorted), then the To-Dos in board order.
     */
    public function open(Request $request): JsonResponse
    {
        $rows = Task::forUser($request->user())->active()->whereIn('list', ['inbox', 'todos'])
            ->get()
            ->sortBy(fn (Task $t) => [$t->list === 'inbox' ? 0 : 1, $t->board_position ?? PHP_INT_MAX, $t->sort_order, $t->id])
            ->values();

        return response()->json([
            'items' => $rows->take(self::OPEN_LIMIT)->map(fn (Task $t) => array_filter([
                'id' => (string) $t->id,
                'title' => Str::limit($t->title, 117),
                'done' => false,
                'meta' => __($t->list === 'inbox' ? 'family.widget.in_inbox' : 'family.widget.todo'),
                'href' => url('/board?item='.$t->id),
                'hub_link' => $t->hub_link_id,
            ], fn ($v) => $v !== null))->values()->all(),
            'total' => $rows->count(),
        ]);
    }

    /** Hub family run: a deadline right at capture (one step), „Muss bis“ or „Wäre schön bis“. */
    public function capture(Request $request, Capture $capture): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'due' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:'.$user->localToday()->toDateString()],
            'due_kind' => ['nullable', 'in:hard,soft'],
        ], ['due.after_or_equal' => __('capture.due.past'), 'due.*' => __('capture.due.invalid')], ['title' => __('family.widget.capture_field')]);
        $task = $capture->inbox($user, $data['title']);

        $toast = __('family.widget.captured');
        if (($data['due'] ?? null) !== null) {
            $hard = ($data['due_kind'] ?? 'hard') === 'hard';
            $task->forceFill([$hard ? 'hard_deadline' : 'soft_deadline' => $data['due']])->save();
            $toast .= ' '.rtrim(__($hard ? 'capture.due.saved_hard' : 'capture.due.saved_soft', ['day' => \App\Http\Controllers\ShellCaptureController::dueLabel($user, $data['due'])]), '.').'.';
        }

        return response()->json(['toast' => $toast, 'refresh' => ['open', 'deadlines']]);
    }

    /**
     * The deadline as the app says it on a row (TaskFace, `shell.hard` / `shell.soft`): „muss bis 18.12.“ or „wäre schön
     * bis 18.12.“, with the date that binds (DueSoon; for a blocker the date of what waits on it).
     */
    private function deadlineText(array $row, \Carbon\CarbonImmutable $now): string
    {
        return __($row['hard'] ? 'shell.hard' : 'shell.soft', ['date' => \App\Services\Planning\DayLabel::short($row['date'], $now)]);
    }

    /** Snapshot of a reported resource: what exists when a link is switched on (`deadline`, `block`). */
    public function resource(Request $request, HubReporter $reporter, string $resource): JsonResponse
    {
        abort_unless(in_array($resource, ['deadline', 'block'], true), 404);

        return response()->json(['items' => $reporter->snapshot($request->user(), $resource)]);
    }

    /** @return Collection<int, array{task: Task, meta: string, tone: string}> */
    private function todayTasks(Request $request): Collection
    {
        $user = $request->user();
        $today = UserClock::now($user)->toDateString();
        $start = UserClock::now($user)->startOfDay()->utc();

        return Task::forUser($user)->whereIn('list', Task::WORK_LISTS)
            ->where(fn ($q) => $q->where('is_completed', false)->orWhere('completed_at', '>=', $start))
            ->get()
            ->map(function (Task $t) use ($today) {
                $planned = $t->toPlannedTask();
                $date = $planned->bindingDeadline();
                if ($date !== null && $date <= $today) {
                    return ['task' => $t, 'meta' => __($date < $today ? 'family.widget.overdue' : 'family.widget.today'), 'tone' => $date < $today ? 'danger' : 'warn', 'sort' => [0, $date]];
                }

                return $t->list === 'todos' && $t->project_id === null && $t->group_id === null
                    ? ['task' => $t, 'meta' => __('family.widget.todo'), 'tone' => 'neutral', 'sort' => [1, $t->board_position ?? PHP_INT_MAX]]
                    : null;
            })
            ->filter()
            ->sortBy(fn (array $r) => [$r['task']->is_completed ? 1 : 0, ...$r['sort'], $r['task']->id])
            ->values();
    }
}
