<?php

namespace Tests\Unit\Planning;

use App\Planning\Session\Phase;
use App\Planning\Session\SessionEngine;
use App\Planning\Session\SessionState;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

/**
 * Step focus-flex: a work session without the pomodoro rhythm. One long work phase, no forced breaks, Done
 * moves on at once, the session is counted up or down to its end, the end never stops anything by itself.
 */
class FreeSessionTest extends TestCase
{
    private SessionEngine $engine;

    protected function setUp(): void
    {
        $this->engine = new SessionEngine(Fixtures::TZ);
    }

    public function test_a_free_session_has_no_break_after_25_minutes(): void
    {
        $s = $this->free('19:00:00');

        $s = $this->engine->at($s, $this->at('20:10:00'));

        $this->assertSame(Phase::Work, $s->phase);
        $this->assertSame(1, $s->taskId);
        $this->assertSame(0, $s->sessionsToday, 'no pomodoro is counted');
        $this->assertSame(70 * 60, $this->engine->workedSeconds($s, $this->at('20:10:00')));
    }

    public function test_done_in_a_free_session_starts_the_next_task_whatever_time_is_left(): void
    {
        $s = $this->engine->setTarget($this->free('19:00:00'), 25);

        $s = $this->engine->completeTask($s, 1, 2, $this->at('19:23:00')); // 2 minutes left

        $this->assertSame(Phase::Work, $s->phase, 'no break in free mode');
        $this->assertSame(2, $s->taskId);
        $this->assertSame([1], $s->doneTaskIds);
        $this->assertSame(0, $this->engine->taskWorkedSeconds($s, $this->at('19:23:00')));
        $this->assertSame(60, $this->engine->taskWorkedSeconds($s, $this->at('19:24:00')));
    }

    public function test_done_without_a_next_task_ends_the_free_session(): void
    {
        $s = $this->engine->completeTask($this->free('19:00:00'), 1, null, $this->at('19:40:00'));

        $this->assertSame(Phase::Idle, $s->phase);
        $this->assertNull($s->startedAt);
        $this->assertSame(SessionState::POMODORO, $s->mode, 'idle is always the plain state');
    }

    public function test_a_chosen_length_counts_work_time_so_a_pause_moves_the_end(): void
    {
        $s = $this->engine->setTarget($this->free('19:00:00'), 60);
        $s = $this->engine->pause($s, $this->at('19:20:00'));
        $s = $this->engine->resume($s, $this->at('19:30:00'));

        $this->assertSame(20 * 60, $this->engine->workedSeconds($s, $this->at('19:30:00')));
        $this->assertSame(40 * 60, $this->engine->secondsToEnd($s, $this->at('19:30:00')));
    }

    public function test_the_end_of_a_block_is_a_wall_clock_time(): void
    {
        $s = $this->free('19:00:00')->with(blockEndsAt: $this->at('20:00:00')->getTimestamp());
        $s = $this->engine->pause($s, $this->at('19:20:00'));

        $this->assertSame(40 * 60, $this->engine->secondsToEnd($s, $this->at('19:20:00')));
        $this->assertSame(35 * 60, $this->engine->secondsToEnd($s, $this->at('19:25:00')), 'the end comes closer during a pause too');
        $s = $this->engine->resume($s, $this->at('19:30:00'));
        $this->assertSame(30 * 60, $this->engine->secondsToEnd($s, $this->at('19:30:00')), 'a pause does not move the end of a block');
    }

    public function test_past_the_end_the_timer_runs_into_overtime_and_nothing_stops(): void
    {
        $s = $this->engine->setTarget($this->free('19:00:00'), 25);

        $later = $this->engine->at($s, $this->at('19:40:00'));

        $this->assertSame(Phase::Work, $later->phase);
        $this->assertSame(-15 * 60, $this->engine->secondsToEnd($later, $this->at('19:40:00')));
        $this->assertSame(0, $this->engine->workSecondsLeft($later, $this->at('19:40:00')));
    }

    public function test_an_open_session_has_no_end(): void
    {
        $s = $this->free('19:00:00');

        $this->assertNull($this->engine->secondsToEnd($s, $this->at('19:30:00')));
        $this->assertNull($this->engine->workSecondsLeft($s, $this->at('19:30:00')));
    }

    public function test_choosing_a_length_replaces_the_end_of_the_block_and_open_clears_it(): void
    {
        $s = $this->free('19:00:00')->with(blockEndsAt: $this->at('21:00:00')->getTimestamp());

        $s = $this->engine->setTarget($s, 45);
        $this->assertNull($s->blockEndsAt);
        $this->assertSame(45, $s->targetMinutes);

        $s = $this->engine->setTarget($s, 10_000);
        $this->assertSame(SessionEngine::MAX_TARGET_MINUTES, $s->targetMinutes, 'clamped');

        $this->assertNull($this->engine->setTarget($s, null)->targetMinutes);
    }

    public function test_a_pomodoro_session_cannot_get_a_free_length(): void
    {
        $s = $this->engine->start(SessionState::idle(), 1, $this->at('19:00:00'));

        $this->assertNull($this->engine->setTarget($s, 60)->targetMinutes);
    }

    public function test_pausing_and_resuming_a_free_session_keeps_it_running_without_a_phase_end(): void
    {
        $s = $this->engine->pause($this->free('19:00:00'), $this->at('19:10:00'));
        $this->assertTrue($s->isPaused());
        $this->assertSame(0, $this->engine->remainingSeconds($s, $this->at('19:15:00')), 'free work has no phase end');

        $s = $this->engine->resume($s, $this->at('19:15:00'));
        $this->assertSame(10 * 60, $this->engine->workedSeconds($s, $this->at('19:15:00')));
    }

    public function test_the_mode_is_chosen_at_the_start_and_kept(): void
    {
        $s = $this->free('19:00:00');
        $this->assertSame(SessionState::FREE, $s->mode);

        // A pomodoro start request inside the running session does not change it.
        $this->assertSame(SessionState::FREE, $this->engine->start($s, 2, $this->at('19:05:00'))->mode);
    }

    public function test_a_stored_state_round_trips_with_its_plan(): void
    {
        $s = $this->free('19:00:00')->with(plan: [5, 3], planMinutes: [1 => 30, 5 => 10, 3 => 45], removedIds: [9], targetMinutes: 90);

        $again = SessionState::fromArray(json_decode(json_encode($s->toArray()), true));

        $this->assertEquals($s, $again);
        $this->assertSame([1 => 30, 5 => 10, 3 => 45], $again->planMinutes);
    }

    public function test_a_row_stored_before_this_step_reads_as_a_pomodoro_session_without_plan(): void
    {
        $old = ['phase' => 'work', 'taskId' => 4, 'phaseStartedAt' => $this->at('19:00:00')->getTimestamp(), 'pausedAt' => null, 'pausedSeconds' => 0, 'sessionsToday' => 1, 'counterDate' => '2026-11-09', 'doneTaskIds' => [2]];

        $s = SessionState::fromArray($old);

        $this->assertSame(SessionState::POMODORO, $s->mode);
        $this->assertSame([], $s->plan);
        $this->assertSame(Phase::ShortBreak, $this->engine->at($s, $this->at('19:26:00'))->phase, 'it carries on as before');
    }

    public function test_pomodoro_work_left_inside_a_block_counts_only_the_pomodoros_that_fit(): void
    {
        // 19:00 start, block ends 20:00: 25 work, 5 break, 25 work, 5 break → 50 minutes of work.
        $s = $this->engine->start(SessionState::idle(), 1, $this->at('19:00:00'))->with(blockEndsAt: $this->at('20:00:00')->getTimestamp());

        $this->assertSame(50 * 60, $this->engine->workSecondsLeft($s, $this->at('19:00:00')));
        $this->assertSame(35 * 60, $this->engine->workSecondsLeft($s, $this->at('19:15:00')), '10 left in this one, 25 in the next');

        // In the break at 19:27: 3 more break minutes, then 25 of work up to 19:55, then nothing fits.
        $this->assertSame(25 * 60, $this->engine->workSecondsLeft($s, $this->at('19:27:00')));
    }

    public function test_pomodoro_work_left_outside_a_block_is_the_running_pomodoro(): void
    {
        $s = $this->engine->start(SessionState::idle(), 1, $this->at('19:00:00'));

        $this->assertSame(15 * 60, $this->engine->workSecondsLeft($s, $this->at('19:10:00')));
        $this->assertSame(25 * 60, $this->engine->workSecondsLeft($this->engine->at($s, $this->at('19:27:00')), $this->at('19:27:00')), 'in the break: the next one');
    }

    public function test_the_work_clock_adds_up_across_pomodoros_without_the_breaks(): void
    {
        $s = $this->engine->start(SessionState::idle(), 1, $this->at('19:00:00'));
        $s = $this->engine->at($s, $this->at('19:27:00')); // break
        $this->assertSame(25 * 60, $this->engine->workedSeconds($s, $this->at('19:27:00')));

        $s = $this->engine->start($s, null, $this->at('19:30:00'));
        $this->assertSame(35 * 60, $this->engine->workedSeconds($s, $this->at('19:40:00')));
        $this->assertSame(35 * 60, $this->engine->taskWorkedSeconds($s, $this->at('19:40:00')), 'the carried-over task keeps its time');
    }

    private function free(string $time): SessionState
    {
        return $this->engine->start(SessionState::idle(), 1, $this->at($time), SessionState::FREE);
    }

    private function at(string $time): CarbonImmutable
    {
        return CarbonImmutable::parse('2026-11-09 '.$time, Fixtures::TZ);
    }
}
