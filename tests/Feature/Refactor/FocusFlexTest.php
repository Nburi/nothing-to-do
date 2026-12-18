<?php

namespace Tests\Feature\Refactor;

use App\Models\Area;
use App\Models\EventCategory;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Planning\Session\Phase;
use App\Planning\Session\SessionState;
use App\Planning\Size;
use App\Services\FocusSession;
use App\Services\Planning\DayLabel;
use App\Services\Planning\DueSoon;
use App\Services\Planning\SetAside;
use App\Services\Planning\Suggestions;
use App\Services\Planning\WeekPlanEditor;
use App\Services\Projects\NextSteps;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * Step focus-flex with storage: free sessions, the session plan, the reasons for taking a task out (and what
 * the pick engine makes of them), and "Demnächst fällig".
 */
class FocusFlexTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        // Monday 9 November 2026, 20:00 in Zurich, inside a pomodoro block 19:30–21:30.
        $this->travelTo(CarbonImmutable::parse('2026-11-09 20:00', 'Europe/Zurich'));
        $this->user = User::factory()->create(['timezone_offset' => 1, 'timezone_auto_dst' => true]);
        $deep = EventCategory::factory()->for($this->user)->pomodoro()->create(['name' => 'Deep work']);
        (new WeekPlanEditor)->addRepeating($this->user, [1, 2, 3, 4, 5], '19:30', '21:30', $deep->id);
    }

    public function test_a_user_without_pomodoro_gets_a_free_session_that_ends_with_the_block(): void
    {
        $this->user->forceFill(['focus_pomodoro' => false])->save();
        $task = $this->task('Bericht', 'tasks', Size::Long);

        $s = app(FocusSession::class)->start($this->user, $task->id);

        $this->assertSame(SessionState::FREE, $s->mode);
        $this->assertSame(CarbonImmutable::parse('2026-11-09 21:30', 'Europe/Zurich')->getTimestamp(), $s->blockEndsAt);
        $this->assertSame(90 * 60, app(FocusSession::class)->clock($this->user, $s)['to_end']);
    }

    public function test_everyone_else_keeps_the_pomodoro_rhythm(): void
    {
        $s = app(FocusSession::class)->start($this->user, $this->task('Bericht', 'tasks')->id);

        $this->assertSame(SessionState::POMODORO, $s->mode);
    }

    public function test_a_new_session_gets_a_plan_for_its_work_time_and_done_follows_it(): void
    {
        $first = $this->task('Erstes', 'tasks', Size::Short, sort: 0);
        $second = $this->task('Zweites', 'tasks', Size::Short, sort: 1);
        $third = $this->task('Drittes', 'tasks', Size::Short, sort: 2);
        $this->task('Viertes', 'tasks', Size::Long, sort: 3);

        $s = app(FocusSession::class)->start($this->user, $first->id);

        // 20:00 to 21:30 in pomodoros: 25 + 25 + 25 = 75 minutes of work; Erstes takes 25, the rest is planned.
        $this->assertSame([$second->id, $third->id, $s->plan[2] ?? null], array_slice([...$s->plan, null, null], 0, 3));
        $this->assertSame($second->id, $s->plan[0]);

        // Drittes goes first by hand; Done follows the plan.
        app(FocusSession::class)->movePlanItem($this->user, $third->id, 0);
        $after = app(FocusSession::class)->done($this->user, $first->id, CarbonImmutable::now()->addMinutes(10));

        $this->assertSame($third->id, $after->taskId);
        $this->assertTrue($first->fresh()->is_completed);
    }

    public function test_an_empty_plan_asks_the_engine_and_skips_what_the_session_took_out(): void
    {
        $a = $this->task('A', 'tasks', sort: 0);
        $b = $this->task('B', 'tasks', sort: 1);
        $c = $this->task('C', 'tasks', sort: 2);
        $sessions = app(FocusSession::class);
        $sessions->start($this->user, $a->id);
        foreach ($sessions->current($this->user)->plan as $id) {
            $sessions->removeFromPlan($this->user, $id);
        }

        $after = $sessions->done($this->user, $a->id, CarbonImmutable::now()->addMinutes(5));

        $this->assertSame(Phase::Idle, $after->phase, 'B and C were taken out: they do not come back, so the session ends');
        $this->assertNull($after->taskId);
        $this->assertFalse($b->fresh()->is_completed);
        $this->assertFalse($c->fresh()->is_completed);
    }

    public function test_taking_out_the_current_task_moves_on_to_the_next_planned_one(): void
    {
        $a = $this->task('A', 'tasks', sort: 0);
        $b = $this->task('B', 'tasks', sort: 1);
        $sessions = app(FocusSession::class);
        $sessions->start($this->user, $a->id);

        $s = $sessions->removeFromPlan($this->user, $a->id);

        $this->assertSame($b->id, $s->taskId);
        $this->assertSame(Phase::Work, $s->phase);
        $this->assertContains($a->id, $s->removedIds);
        $this->assertFalse($a->fresh()->is_completed, 'taking out is not finishing');
    }

    public function test_a_longer_length_tops_the_plan_up(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-09 22:00', 'Europe/Zurich')); // outside the block
        $this->user->forceFill(['focus_pomodoro' => false])->save();
        $a = $this->task('A', 'todos', Size::Quick, sort: 0);
        foreach (range(1, 6) as $i) {
            $this->task("T{$i}", 'tasks', Size::Short, sort: $i);
        }
        $sessions = app(FocusSession::class);
        $open = $sessions->start($this->user, $a->id);
        $this->assertNull($open->blockEndsAt);
        $this->assertNull($open->targetMinutes);

        $s = $sessions->setLength($this->user, 120);

        $plan = $sessions->plan($this->user, $s);
        $this->assertSame(120, $plan->workMinutesLeft);
        $this->assertGreaterThanOrEqual(100, $plan->plannedMinutes, 'the plan grows towards the new length');
        $this->assertLessThanOrEqual(120, $plan->plannedMinutes);
    }

    public function test_blocked_by_an_existing_task_sets_it_aside_and_the_blocker_comes_first(): void
    {
        $due = $this->task('Abgabe', 'tasks', Size::Short, sort: 5, hard: '2026-11-11');
        $blocker = $this->task('Daten holen', 'tasks', Size::Short, sort: 9);
        $this->task('Anderes', 'tasks', Size::Short, sort: 0, hard: '2026-11-13');
        $this->together($due, $blocker); // decision 8: waiting lives inside one group or project

        app(SetAside::class)->apply($this->user, $due->id, 'blocked', ['blocker_id' => $blocker->id]);

        $this->assertSame($blocker->id, $due->fresh()->waits_on_id);
        $suggestion = app(Suggestions::class)->current($this->user);
        $this->assertSame($blocker->id, $suggestion->task->id, 'the blocker carries the 11th and goes first');
        $this->assertSame(__('pick.why.unblocks_deadline', ['deadline' => DayLabel::for('2026-11-11', CarbonImmutable::now('Europe/Zurich'))]), $suggestion->why);

        $blocker->forceFill(['is_completed' => true, 'completed_at' => now()])->save();
        $this->assertSame($due->id, app(Suggestions::class)->current($this->user)->task->id, 'done blocker: the task is back');
    }

    public function test_a_blocker_of_a_soft_date_says_should_not_must(): void
    {
        $wish = $this->task('Vortrag', 'tasks', Size::Short, sort: 5, soft: '2026-11-11');
        $blocker = $this->task('Folien holen', 'tasks', Size::Short, sort: 9);
        $this->together($wish, $blocker);

        app(SetAside::class)->apply($this->user, $wish->id, 'blocked', ['blocker_id' => $blocker->id]);

        $suggestion = app(Suggestions::class)->current($this->user);
        $this->assertSame($blocker->id, $suggestion->task->id);
        $this->assertSame(__('pick.why.unblocks_soft', ['deadline' => DayLabel::for('2026-11-11', CarbonImmutable::now('Europe/Zurich'))]), $suggestion->why);
    }

    public function test_two_tasks_can_never_wait_on_each_other(): void
    {
        $a = $this->task('A', 'tasks');
        $b = $this->task('B', 'tasks');
        $c = $this->task('C', 'tasks');
        $this->together($a, $b, $c);
        app(SetAside::class)->apply($this->user, $b->id, 'blocked', ['blocker_id' => $a->id]);
        app(SetAside::class)->apply($this->user, $c->id, 'blocked', ['blocker_id' => $b->id]);

        try {
            app(SetAside::class)->apply($this->user, $a->id, 'blocked', ['blocker_id' => $c->id]);
            $this->fail('A loop was saved');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('blocker', $e->errors());
        }

        $this->assertNull($a->fresh()->waits_on_id);
    }

    public function test_a_new_blocker_is_a_to_do_in_the_same_area_and_undo_removes_it_again(): void
    {
        $area = Area::factory()->for($this->user)->create(['name' => 'Schule']);
        $task = $this->task('Vortrag', 'tasks');
        $task->forceFill(['area_id' => $area->id])->save();
        $this->together($task);

        $record = app(SetAside::class)->apply($this->user, $task->id, 'blocked', ['title' => '  Folien von Lea holen ']);

        $blocker = Task::find($record['created']);
        $this->assertSame('Folien von Lea holen', $blocker->title);
        $this->assertSame('todos', $blocker->list);
        $this->assertSame($area->id, $blocker->area_id);
        $this->assertSame($blocker->id, $task->fresh()->waits_on_id);

        app(SetAside::class)->undo($this->user, $record);

        $this->assertNull($task->fresh()->waits_on_id);
        $this->assertSoftDeleted($blocker);
    }

    public function test_blocked_needs_a_task_or_a_title(): void
    {
        $task = $this->task('A', 'tasks');

        $this->expectException(ValidationException::class);
        app(SetAside::class)->apply($this->user, $task->id, 'blocked', ['title' => '   ']);
    }

    public function test_another_users_task_cannot_block(): void
    {
        $other = Task::forceCreate(['user_id' => User::factory()->create()->id, 'title' => 'Fremd', 'list' => 'tasks']);
        $task = $this->task('A', 'tasks');
        $this->together($task);

        try {
            app(SetAside::class)->apply($this->user, $task->id, 'blocked', ['blocker_id' => $other->id]);
            $this->fail('A foreign task was linked');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('blocker', $e->errors());
        }
    }

    public function test_not_today_sets_the_task_aside_until_tomorrow(): void
    {
        $task = $this->task('Heute nicht', 'tasks', sort: 0);
        $this->task('Anderes', 'tasks', sort: 1);

        app(SetAside::class)->apply($this->user, $task->id, 'not_today');

        $this->assertSame('2026-11-10', $task->fresh()->snoozed_until->toDateString());
        $this->assertNotSame($task->id, app(Suggestions::class)->current($this->user)->task->id);

        $this->travelTo(CarbonImmutable::parse('2026-11-10 20:00', 'Europe/Zurich'));
        $this->assertSame($task->id, app(Suggestions::class)->current($this->user)->task->id, 'tomorrow it is back');
    }

    public function test_waiting_for_needs_a_day_and_keeps_the_note(): void
    {
        $task = $this->task('Offerte', 'tasks');

        try {
            app(SetAside::class)->apply($this->user, $task->id, 'waiting', ['note' => 'Antwort von Anna']);
            $this->fail('No day given');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('days', $e->errors());
        }

        app(SetAside::class)->apply($this->user, $task->id, 'waiting', ['note' => 'Antwort von Anna', 'days' => 3]);

        $fresh = $task->fresh();
        $this->assertSame('2026-11-12', $fresh->snoozed_until->toDateString());
        $this->assertSame('Antwort von Anna', $fresh->waiting_for);
    }

    public function test_too_big_with_a_first_piece_makes_a_quick_to_do_the_task_waits_on(): void
    {
        $task = $this->task('Bachelorarbeit', 'tasks', Size::Block);
        $this->together($task); // a loose task gets the piece without the link (WaitsInsideTest)

        $record = app(SetAside::class)->apply($this->user, $task->id, 'too_big', ['title' => 'Gliederung skizzieren']);

        $piece = Task::find($record['created']);
        $this->assertSame(Size::Quick, $piece->size);
        $this->assertSame($piece->id, $task->fresh()->waits_on_id);
    }

    public function test_not_needed_deletes_softly_and_undo_brings_it_back(): void
    {
        $task = $this->task('Unnötig', 'tasks');

        $record = app(SetAside::class)->apply($this->user, $task->id, 'not_needed');
        $this->assertSoftDeleted($task);

        app(SetAside::class)->undo($this->user, $record);
        $this->assertNotSoftDeleted($task);
    }

    public function test_an_unknown_reason_is_refused(): void
    {
        $this->expectException(ValidationException::class);
        app(SetAside::class)->apply($this->user, $this->task('A', 'tasks')->id, 'because');
    }

    public function test_due_soon_lists_the_next_fourteen_days_overdue_first(): void
    {
        $this->task('Überfällig', 'tasks', hard: '2026-11-07');
        $this->task('Heute weich', 'todos', soft: '2026-11-09');
        $this->task('Freitag fix', 'tasks', hard: '2026-11-13');
        $this->task('Übernächste Woche', 'tasks', hard: '2026-11-20'); // round 2: 14 days, not 7
        $this->task('Zu weit weg', 'tasks', hard: '2026-11-23');
        $this->task('Idee mit Datum', 'later', soft: '2026-11-10');
        $this->task('Ohne Datum', 'tasks');

        $groups = app(DueSoon::class)->for($this->user);

        $this->assertSame(['overdue', '2026-11-09', '2026-11-13', '2026-11-20'], array_column($groups, 'key'));
        $this->assertSame('Überfällig', $groups[0]['tasks'][0]['task']->title);
        $this->assertFalse($groups[1]['tasks'][0]['hard']);
        $this->assertTrue($groups[2]['tasks'][0]['hard']);
        $this->assertSame(4, app(DueSoon::class)->count($this->user));
    }

    public function test_a_project_step_waiting_on_another_step_is_hidden_from_its_card_until_that_is_done(): void
    {
        // Decision 8: before, a loose task could block a step; now the blocker is a step of the same project.
        $project = Project::forceCreate(['user_id' => $this->user->id, 'name' => 'P', 'sort_order' => 1]);
        $blocker = $this->task('Erster Schritt', 'todos');
        $step = $this->task('Schritt', 'tasks');
        $blocker->forceFill(['project_id' => $project->id])->save();
        $step->forceFill(['project_id' => $project->id])->save();

        app(SetAside::class)->apply($this->user, $step->id, 'blocked', ['blocker_id' => $blocker->id]);

        $this->assertContains($step->id, app(NextSteps::class)->hiddenTaskIds($this->user));
    }

    /** Decision 8: put tasks into one group, so they may wait on each other. */
    private function together(Task ...$tasks): void
    {
        $group = \App\Models\TaskGroup::forceCreate(['user_id' => $this->user->id, 'name' => 'Zusammen', 'list' => 'tasks']);
        foreach ($tasks as $task) {
            $task->forceFill(['group_id' => $group->id])->save();
        }
    }

    private function task(string $title, string $list, ?Size $size = null, int $sort = 0, ?string $hard = null, ?string $soft = null): Task
    {
        return Task::forceCreate(['user_id' => $this->user->id, 'title' => $title, 'list' => $list, 'size' => $size, 'sort_order' => $sort, 'board_position' => $sort, 'hard_deadline' => $hard, 'soft_deadline' => $soft]);
    }
}
