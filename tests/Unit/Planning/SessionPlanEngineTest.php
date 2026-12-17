<?php

namespace Tests\Unit\Planning;

use App\Planning\Session\Phase;
use App\Planning\Session\SessionEngine;
use App\Planning\Session\SessionState;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

/**
 * Step focus-flex: the plan of a work session in the engine. The caller fills it; the engine keeps it in order
 * through Done, breaks, swaps and edits, and never loses a planned task.
 */
class SessionPlanEngineTest extends TestCase
{
    private SessionEngine $engine;

    protected function setUp(): void
    {
        $this->engine = new SessionEngine(Fixtures::TZ);
    }

    public function test_done_takes_the_next_task_and_drops_it_from_the_plan(): void
    {
        $s = $this->planned([2, 3]);

        $s = $this->engine->completeTask($s, 1, 2, $this->at('19:10:00'));

        $this->assertSame(2, $s->taskId);
        $this->assertSame([3], $s->plan);
        $this->assertArrayNotHasKey(1, $s->planMinutes, 'the finished task leaves the minutes');
    }

    public function test_a_break_keeps_the_plan_and_the_next_task_waits_for_the_next_pomodoro(): void
    {
        $s = $this->planned([2, 3]);

        $s = $this->engine->completeTask($s, 1, 2, $this->at('19:22:00')); // 3 minutes left: break now

        $this->assertSame(Phase::ShortBreak, $s->phase);
        $this->assertSame(2, $s->taskId);
        $this->assertSame([3], $s->plan);
    }

    public function test_starting_another_task_after_a_break_keeps_the_carried_one_at_the_top(): void
    {
        $s = $this->engine->at($this->planned([2, 3]), $this->at('19:27:00')); // break, task 1 carried over

        $s = $this->engine->start($s, 3, $this->at('19:28:00'));

        $this->assertSame(Phase::Work, $s->phase);
        $this->assertSame(3, $s->taskId);
        $this->assertSame([1, 2], $s->plan);
    }

    public function test_add_remove_move_and_minutes(): void
    {
        $s = $this->planned([2]);

        $s = $this->engine->addToPlan($s, 4, 20);
        $s = $this->engine->addToPlan($s, 5, null, 0);
        $this->assertSame([5, 2, 4], $s->plan);
        $this->assertSame(20, $s->minutesFor(4));

        $this->assertSame([5, 2, 4], $this->engine->addToPlan($s, 2, 99)->plan, 'already planned: unchanged');
        $this->assertSame([5, 2, 4], $this->engine->addToPlan($s, 1, 99)->plan, 'the current task: unchanged');

        $s = $this->engine->movePlanItem($s, 4, 0);
        $this->assertSame([4, 5, 2], $s->plan);

        $s = $this->engine->setMinutes($s, 5, 3);
        $this->assertSame(SessionEngine::MIN_MINUTES, $s->minutesFor(5), 'clamped to 5');
        $s = $this->engine->setMinutes($s, 1, 40);
        $this->assertSame(40, $s->minutesFor(1), 'the current task has minutes too');
        $this->assertSame([1 => 40, 4 => 20, 5 => 5], array_intersect_key($s->planMinutes, [1 => 0, 4 => 0, 5 => 0]), 'integer keys survive');

        $s = $this->engine->removeFromPlan($s, 5);
        $this->assertSame([4, 2], $s->plan);
        $this->assertSame([5], $s->removedIds);

        $s = $this->engine->addToPlan($s, 5, null);
        $this->assertSame([], $s->removedIds, 'adding it again by hand is allowed');
    }

    public function test_switching_puts_the_current_task_back_on_top_when_asked(): void
    {
        $s = $this->planned([2, 3]);

        $swapped = $this->engine->switchTask($s, 3, $this->at('19:05:00'), keepCurrent: true);
        $this->assertSame(3, $swapped->taskId);
        $this->assertSame([1, 2], $swapped->plan);

        $dropped = $this->engine->switchTask($this->engine->forget($s, 1), 2, $this->at('19:05:00'));
        $this->assertSame(2, $dropped->taskId);
        $this->assertSame([3], $dropped->plan);
        $this->assertSame([1], $dropped->removedIds);
    }

    public function test_switching_to_nothing_ends_the_session(): void
    {
        $s = $this->engine->switchTask($this->planned([]), null, $this->at('19:05:00'));

        $this->assertSame(Phase::Idle, $s->phase);
        $this->assertSame([], $s->plan);
    }

    public function test_stop_clears_the_plan_and_a_new_session_starts_fresh(): void
    {
        $s = $this->engine->stop($this->planned([2, 3]), $this->at('19:10:00'));
        $this->assertSame([], $s->plan);

        $again = $this->engine->start($s, 9, $this->at('19:30:00'));
        $this->assertSame([], $again->plan);
        $this->assertSame($this->at('19:30:00')->getTimestamp(), $again->startedAt);
    }

    public function test_nothing_is_planned_while_idle(): void
    {
        $this->assertEquals(SessionState::idle(), $this->engine->addToPlan(SessionState::idle(), 3, 10));
    }

    private function planned(array $plan): SessionState
    {
        $s = $this->engine->start(SessionState::idle(), 1, $this->at('19:00:00'));

        return $this->engine->withPlan($s, $plan, [1 => 25] + array_fill_keys($plan, 10));
    }

    private function at(string $time): CarbonImmutable
    {
        return CarbonImmutable::parse('2026-11-09 '.$time, Fixtures::TZ);
    }
}
