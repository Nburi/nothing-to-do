<?php

namespace Tests\Unit\Planning;

use App\Planning\Battery;
use App\Planning\Pick\Blocking;
use App\Planning\Pick\PickCandidate;
use App\Planning\Pick\PickEngine;
use App\Planning\Pick\Reason;
use App\Planning\PlannedTask;
use App\Planning\Size;
use App\Planning\StartBy;
use PHPUnit\Framework\TestCase;

/**
 * Step focus-flex, "Blockiert durch …": a waiting task is left out, its blocker carries its urgency, and two
 * tasks can never wait on each other.
 */
class BlockingTest extends TestCase
{
    public function test_a_direct_loop_is_refused(): void
    {
        // B waits on A; "A waits on B" would close the loop.
        $this->assertTrue(Blocking::wouldLoop([2 => 1], 1, 2));
        $this->assertFalse(Blocking::wouldLoop([2 => 1], 3, 2));
    }

    public function test_a_loop_round_a_chain_is_refused(): void
    {
        // C waits on B, B waits on A: "A waits on C" closes A → C → B → A.
        $this->assertTrue(Blocking::wouldLoop([3 => 2, 2 => 1], 1, 3));
        $this->assertFalse(Blocking::wouldLoop([3 => 2, 2 => 1], 4, 3));
    }

    public function test_a_task_cannot_wait_on_itself(): void
    {
        $this->assertTrue(Blocking::wouldLoop([], 5, 5));
    }

    public function test_a_stored_loop_does_not_hang_the_check(): void
    {
        $this->assertFalse(Blocking::wouldLoop([1 => 2, 2 => 1], 9, 1));
    }

    public function test_the_blocker_carries_the_hard_deadline_and_the_marker(): void
    {
        $waiting = new PlannedTask(1, Size::Short, hardDeadline: '2026-11-12', important: true);
        $blocker = new PlannedTask(2, Size::Quick);

        [, $carried] = Blocking::inherit([$waiting, $blocker], [1 => 2]);

        $this->assertSame('2026-11-12', $carried->hardDeadline);
        $this->assertNull($carried->softDeadline);
        $this->assertTrue($carried->important);
        $this->assertSame(1, $carried->unblocks);
    }

    public function test_a_soft_deadline_stays_soft_and_an_earlier_own_date_stays(): void
    {
        $waiting = new PlannedTask(1, Size::Short, softDeadline: '2026-11-20');
        $blocker = new PlannedTask(2, Size::Quick, softDeadline: '2026-11-15');

        [, $carried] = Blocking::inherit([$waiting, $blocker], [1 => 2]);

        $this->assertSame('2026-11-15', $carried->softDeadline, 'its own earlier date wins');
        $this->assertNull($carried->hardDeadline);
    }

    public function test_urgency_travels_along_a_chain(): void
    {
        // A (due 12.) waits on B, B waits on C: C must start first.
        $a = new PlannedTask(1, Size::Short, hardDeadline: '2026-11-12');
        $b = new PlannedTask(2, Size::Short);
        $c = new PlannedTask(3, Size::Quick);

        [, $b2, $c2] = Blocking::inherit([$a, $b, $c], [1 => 2, 2 => 3]);

        $this->assertSame('2026-11-12', $b2->hardDeadline);
        $this->assertSame('2026-11-12', $c2->hardDeadline);
    }

    public function test_a_stored_loop_does_not_hang_the_inheritance(): void
    {
        $tasks = Blocking::inherit([new PlannedTask(1, Size::Short, hardDeadline: '2026-11-12'), new PlannedTask(2, Size::Short)], [1 => 2, 2 => 1]);

        $this->assertCount(2, $tasks);
    }

    public function test_only_links_to_open_tasks_block(): void
    {
        $this->assertSame([1], Blocking::blockedIds([1 => 2, 3 => 4], [1, 2, 3]));
    }

    public function test_the_blocker_ranks_where_the_task_it_frees_would_have_ranked(): void
    {
        $due = new PlannedTask(1, Size::Short, hardDeadline: '2026-11-11');
        $other = new PlannedTask(2, Size::Short, hardDeadline: '2026-11-14');
        $blocker = new PlannedTask(3, Size::Quick);
        $planned = Blocking::inherit([$due, $other, $blocker], [1 => 3]);

        $picks = (new PickEngine)->rank(
            array_map(fn (PlannedTask $t, int $i) => new PickCandidate($t, $i), $planned, array_keys($planned)),
            Battery::Okay, null, new StartBy([], []), '2026-11-09', exclude: [1],
        );

        $this->assertSame([3, 2], array_map(fn ($p) => $p->taskId, $picks), 'the blocked task is out, its blocker comes first');
        $this->assertSame(Reason::Unblocks, $picks[0]->reason);
    }
}
