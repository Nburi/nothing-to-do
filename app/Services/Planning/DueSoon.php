<?php

namespace App\Services\Planning;

use App\Models\Task;
use App\Models\User;
use App\Support\UserClock;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * "Demnächst fällig" (step focus-flex): the open tasks whose deadline binds within the next days, a calm list one
 * tap away from the focus screen and the board. Hard and soft deadlines, with the project stage date the engine
 * also sees (planningSoftDeadline). Overdue tasks come first. Inbox, To-dos and Tasks only: Later is "someday",
 * its dates belong to the Ideen page. Read-only.
 *
 * A blocker („Blockiert durch …“) carries the deadline of what waits on it, as the engine does (Pick\Blocking): it is
 * listed with that date and says for whom („damit „X“ weitergeht“), also along a chain. Derived, never written.
 */
final class DueSoon
{
    /** Today and the 13 days after it (round 2, Niels 2026-12-18: 14 days, like the hub's "Deadlines" card). */
    public const DAYS = 14;

    /**
     * @return list<array{key: string, label: string, overdue: bool, tasks: Collection<int, array{task: Task, hard: bool, date: string, for: ?Task}>}>
     */
    public function for(User $user, ?CarbonImmutable $now = null, int $days = self::DAYS): array
    {
        $now = UserClock::now($user, $now);
        $today = $now->toDateString();
        $last = $now->addDays(max(1, $days) - 1)->toDateString();

        $rows = Task::forUser($user)->active()->whereIn('list', Task::BOARD_LISTS)
            ->where(fn ($q) => $q->whereNotNull('hard_deadline')->orWhereNotNull('soft_deadline')
                ->orWhereNotNull('deadline')->orWhereNotNull('due_date')->orWhereNotNull('stage_id'))
            ->with(['stage:id,target_date', 'area'])
            ->get()
            ->mapWithKeys(function (Task $t) {
                $planned = $t->toPlannedTask();

                return [$t->id => ['task' => $t, 'date' => $planned->bindingDeadline(), 'hard' => $planned->bindingIsHard(), 'for' => null]];
            })
            ->filter(fn (array $r) => $r['date'] !== null);

        $rows = $this->withBlockers($user, $rows)
            ->filter(fn (array $r) => $r['date'] <= $last)
            ->sortBy(fn (array $r) => [$r['date'], $r['hard'] ? 0 : 1, $r['task']->is_important ? 0 : 1, $r['task']->board_position ?? PHP_INT_MAX, $r['task']->id]);

        $groups = [];
        foreach ($rows as $row) {
            $overdue = $row['date'] < $today;
            $key = $overdue ? 'overdue' : $row['date'];
            $groups[$key] ??= [
                'key' => $key,
                'label' => $overdue ? __('focus.due.overdue') : DayLabel::for($row['date'], $now),
                // The list's heading, beside the date: „Sonntag · 27.12.“ in every week (round 2).
                'heading' => $overdue ? __('focus.due.overdue') : DayLabel::heading($row['date'], $now),
                'overdue' => $overdue,
                'tasks' => collect(),
            ];
            $groups[$key]['tasks']->push($row);
        }

        return array_values($groups);
    }

    /**
     * Adds the open blockers of dated tasks with the waiting task's date where it binds earlier (hard before soft).
     *
     * @param  Collection<int, array{task: Task, hard: bool, date: string, for: ?Task}>  $rows  keyed by task id
     * @return Collection<int, array{task: Task, hard: bool, date: string, for: ?Task}>
     */
    private function withBlockers(User $user, Collection $rows): Collection
    {
        $waitsOn = Task::forUser($user)->active()->whereNotNull('waits_on_id')->pluck('waits_on_id', 'id')->map(fn ($id) => (int) $id)->all();
        if ($waitsOn === []) {
            return $rows;
        }

        $carry = [];
        foreach ($rows as $row) {
            $seen = [$row['task']->id => true];
            for ($at = $waitsOn[$row['task']->id] ?? null; $at !== null && ! isset($seen[$at]); $at = $waitsOn[$at] ?? null) {
                $seen[$at] = true;
                $best = $carry[$at] ?? null;
                if ($best === null || [$row['date'], $row['hard'] ? 0 : 1] < [$best['date'], $best['hard'] ? 0 : 1]) {
                    $carry[$at] = ['date' => $row['date'], 'hard' => $row['hard'], 'for' => $row['task']];
                }
            }
        }

        $blockers = Task::forUser($user)->active()->whereIn('list', Task::BOARD_LISTS)->whereIn('id', array_keys($carry))
            ->with(['stage:id,target_date', 'area'])->get();
        foreach ($blockers as $blocker) {
            $carried = $carry[$blocker->id];
            $own = $rows->get($blocker->id);
            if ($own !== null && [$own['date'], $own['hard'] ? 0 : 1] <= [$carried['date'], $carried['hard'] ? 0 : 1]) {
                continue;
            }
            $rows->put($blocker->id, ['task' => $own['task'] ?? $blocker] + $carried);
        }

        return $rows;
    }

    public function count(User $user, ?CarbonImmutable $now = null): int
    {
        return array_sum(array_map(fn (array $g) => $g['tasks']->count(), $this->for($user, $now)));
    }
}
