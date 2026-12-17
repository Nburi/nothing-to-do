<?php

namespace App\Planning\Pick;

use App\Planning\PlannedTask;

/**
 * "Blockiert durch …" (step focus-flex): a task waits on another open task (`tasks.waits_on_id`, the
 * project "wartet auf" of step 4.3, now between any two tasks). Pure: no database, no clock.
 *
 * - A waiting task is not suggested while its blocker is open (the caller leaves it out of the pool).
 * - The blocker carries the waiting task's urgency: its earlier deadline (hard stays hard) and „Wichtig".
 *   Along a chain (A waits on B, B on C) C carries A's urgency too, so the first link is suggested first.
 * - Links never form a loop: A waits on B waits on A is refused before it is saved (wouldLoop).
 */
final class Blocking
{
    /**
     * Would "$waiter waits on $blocker" close a loop, given the links that exist?
     *
     * @param  array<int, int>  $waitsOn  waiting task id => the task it waits on
     */
    public static function wouldLoop(array $waitsOn, int $waiter, int $blocker): bool
    {
        $seen = [];
        for ($at = $blocker; $at !== null && ! isset($seen[$at]); $at = $waitsOn[$at] ?? null) {
            if ($at === $waiter) {
                return true;
            }
            $seen[$at] = true;
        }

        return false;
    }

    /**
     * The tasks with their blockers carrying the urgency of what waits on them. Links to tasks that are not in
     * the list (done, deleted, another list) carry nothing. A loop that is already stored (older data) stops
     * the walk instead of running forever.
     *
     * @param  list<PlannedTask>  $tasks
     * @param  array<int, int>  $waitsOn  waiting task id => the task it waits on
     * @return list<PlannedTask> in the same order
     */
    public static function inherit(array $tasks, array $waitsOn): array
    {
        $byId = [];
        foreach ($tasks as $task) {
            $byId[$task->id] = $task;
        }

        foreach ($tasks as $waiter) {
            $carried = $byId[$waiter->id];
            $seen = [$waiter->id => true];
            for ($at = $waitsOn[$waiter->id] ?? null; $at !== null && isset($byId[$at]) && ! isset($seen[$at]); $at = $waitsOn[$at] ?? null) {
                $seen[$at] = true;
                $byId[$at] = $byId[$at]->inheriting($carried);
                $carried = $byId[$at];
            }
        }

        return array_map(fn (PlannedTask $t) => $byId[$t->id], $tasks);
    }

    /**
     * The tasks that wait on an open task and so must not be suggested.
     *
     * @param  array<int, int>  $waitsOn  waiting task id => the task it waits on
     * @param  list<int>  $openIds  every open task of the user (any list)
     * @return list<int>
     */
    public static function blockedIds(array $waitsOn, array $openIds): array
    {
        $open = array_flip($openIds);

        return array_values(array_map('intval', array_keys(array_filter($waitsOn, fn (int $on, int $waiter) => isset($open[$on]) && isset($open[$waiter]), ARRAY_FILTER_USE_BOTH))));
    }
}
