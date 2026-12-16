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
 */
final class DueSoon
{
    /** Today and the six days after it. */
    public const DAYS = 7;

    /**
     * @return list<array{key: string, label: string, overdue: bool, tasks: Collection<int, array{task: Task, hard: bool, date: string}>}>
     */
    public function for(User $user, ?CarbonImmutable $now = null): array
    {
        $now = UserClock::now($user, $now);
        $today = $now->toDateString();
        $last = $now->addDays(self::DAYS - 1)->toDateString();

        $rows = Task::forUser($user)->active()->whereIn('list', Task::BOARD_LISTS)
            ->where(fn ($q) => $q->whereNotNull('hard_deadline')->orWhereNotNull('soft_deadline')
                ->orWhereNotNull('deadline')->orWhereNotNull('due_date')->orWhereNotNull('stage_id'))
            ->with(['stage:id,target_date', 'area'])
            ->get()
            ->map(function (Task $t) {
                $planned = $t->toPlannedTask();

                return ['task' => $t, 'date' => $planned->bindingDeadline(), 'hard' => $planned->bindingIsHard()];
            })
            ->filter(fn (array $r) => $r['date'] !== null && $r['date'] <= $last)
            ->sortBy(fn (array $r) => [$r['date'], $r['hard'] ? 0 : 1, $r['task']->is_important ? 0 : 1, $r['task']->board_position ?? PHP_INT_MAX, $r['task']->id]);

        $groups = [];
        foreach ($rows as $row) {
            $overdue = $row['date'] < $today;
            $key = $overdue ? 'overdue' : $row['date'];
            $groups[$key] ??= [
                'key' => $key,
                'label' => $overdue ? __('focus.due.overdue') : DayLabel::for($row['date'], $now),
                'overdue' => $overdue,
                'tasks' => collect(),
            ];
            $groups[$key]['tasks']->push($row);
        }

        return array_values($groups);
    }

    public function count(User $user, ?CarbonImmutable $now = null): int
    {
        return array_sum(array_map(fn (array $g) => $g['tasks']->count(), $this->for($user, $now)));
    }
}
