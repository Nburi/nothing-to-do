<?php

namespace Tests\Feature\Refactor;

use App\Livewire\Shell\Board;
use App\Livewire\Shell\FocusSettings;
use App\Livewire\Shell\ItemEditor;
use App\Models\EventCategory;
use App\Models\Task;
use App\Models\User;
use App\Planning\Session\Phase;
use App\Planning\Size;
use App\Services\FocusSession;
use App\Services\Planning\EveningReset;
use App\Services\Planning\WeekPlanEditor;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Step focus-flex on the focus screen: the free timer, the plan with its quick edits, taking a task out with a
 * reason (and taking that back), "Demnächst fällig" and the settings card.
 */
class FocusScreenTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('de');
        $this->travelTo(CarbonImmutable::parse('2026-11-09 20:00', 'Europe/Zurich'));
        $this->user = User::factory()->create(['timezone_offset' => 1, 'timezone_auto_dst' => true]);
        $deep = EventCategory::factory()->for($this->user)->pomodoro()->create(['name' => 'Deep work']);
        (new WeekPlanEditor)->addRepeating($this->user, [1, 2, 3, 4, 5], '19:30', '21:30', $deep->id);
        app(EveningReset::class)->close($this->user);
        app(EveningReset::class)->answerBattery($this->user, null);
        $this->actingAs($this->user);
    }

    public function test_a_free_session_shows_the_free_timer_and_the_plan_in_both_layouts(): void
    {
        $this->user->forceFill(['focus_pomodoro' => false])->save();
        $a = $this->task('Bericht schreiben', 'tasks', sort: 0);
        $this->task('Mails beantworten', 'tasks', sort: 1);
        app(FocusSession::class)->start($this->user, $a->id);

        $html = $this->get('/board')->assertOk()->getContent();

        $this->assertSame(2, substr_count($html, 'data-focus-timer'), 'Werkbank and Stapel');
        $this->assertSame(2, substr_count($html, 'data-session-plan'));
        $this->assertStringContainsString('Mails beantworten', $html);
        $this->assertStringContainsString(__('focus.timer.until', ['time' => '21:30']), $html);
    }

    public function test_a_pomodoro_session_keeps_the_ring_and_gets_the_plan(): void
    {
        $a = $this->task('Bericht schreiben', 'tasks');
        app(FocusSession::class)->start($this->user, $a->id);

        $html = $this->get('/board')->assertOk()->getContent();

        $this->assertStringNotContainsString('data-focus-timer', $html);
        $this->assertStringContainsString('role="timer"', $html);
        $this->assertSame(2, substr_count($html, 'data-session-plan'));
    }

    public function test_add_a_task_and_plan_a_new_one(): void
    {
        $a = $this->task('A', 'tasks', sort: 0);
        $later = $this->task('Später mal', 'later', sort: 5);
        app(FocusSession::class)->start($this->user, $a->id);

        Livewire::test(Board::class)
            ->set('planSearch', 'Später')
            ->assertSee('Später mal')
            ->call('addToPlan', $later->id)
            ->assertSet('notice', __('focus.plan.added', ['title' => 'Später mal']))
            ->call('planNew', 'Neu eingeplant')
            ->assertHasNoErrors();

        $state = app(FocusSession::class)->current($this->user);
        $this->assertContains($later->id, $state->plan);
        $new = Task::where('title', 'Neu eingeplant')->sole();
        $this->assertSame('todos', $new->list);
        $this->assertSame($new->id, $state->plan[count($state->plan) - 1]);
    }

    public function test_the_search_ignores_case_accents_and_sharp_s_and_never_offers_a_duplicate(): void
    {
        $a = $this->task('Läuft', 'tasks', sort: 0);
        $this->task('Äpfel kaufen', 'todos', sort: 1);
        $this->task('Straße fegen', 'todos', sort: 2);
        $this->task('Café reservieren', 'inbox', sort: 3);
        app(FocusSession::class)->start($this->user, $a->id);

        $board = Livewire::test(Board::class);
        $board->set('planSearch', 'äpfel')->assertSee('Äpfel kaufen');
        $board->set('planSearch', 'strasse')->assertSee('Straße fegen');
        $board->set('planSearch', 'cafe')->assertSee('Café reservieren');

        // An exact title: no "plan it as a new To-do" (that would be a duplicate).
        $board->set('planSearch', 'äpfel kaufen')->assertDontSee(__('focus.plan.add_new', ['title' => 'äpfel kaufen']));
        $this->assertTrue($board->instance()->planPickable['exact']);

        // The running task is in the plan: found, marked „Im Plan“, not "nothing found".
        $board->set('planSearch', 'läuft')->assertSee('data-plan-already', false)->assertDontSee(__('focus.plan.nothing_found'));
    }

    public function test_more_results_than_shown_say_so(): void
    {
        $a = $this->task('Läuft', 'tasks', sort: 0);
        foreach (range(1, 12) as $i) {
            $this->task("Notiz {$i}", 'inbox', sort: $i);
        }
        app(FocusSession::class)->start($this->user, $a->id);

        Livewire::test(Board::class)->set('planSearch', 'notiz')->assertSee(__('focus.plan.more', ['count' => 4]));
    }

    public function test_planning_an_empty_title_says_so_at_the_field(): void
    {
        app(FocusSession::class)->start($this->user, $this->task('A', 'tasks')->id);

        Livewire::test(Board::class)->call('planNew', '   ')->assertHasErrors('planSearch');
    }

    public function test_minutes_order_and_do_now(): void
    {
        $a = $this->task('A', 'tasks', sort: 0);
        $b = $this->task('B', 'tasks', sort: 1);
        $c = $this->task('C', 'tasks', sort: 2);
        app(FocusSession::class)->start($this->user, $a->id);

        Livewire::test(Board::class)
            ->call('setPlanMinutes', $b->id, 40)
            ->call('movePlan', $c->id, 0)
            ->call('switchPlan', $c->id);

        $state = app(FocusSession::class)->current($this->user);
        $this->assertSame($c->id, $state->taskId);
        $this->assertSame([$a->id, $b->id], array_slice($state->plan, 0, 2), 'the running one goes back to the top');
        $this->assertSame(40, $state->minutesFor($b->id));
    }

    public function test_taking_out_with_a_new_blocker_puts_the_blocker_in_its_place_and_undo_restores_both(): void
    {
        $a = $this->task('A', 'tasks', sort: 0);
        $b = $this->task('Vortrag', 'tasks', sort: 1);
        $this->task('C', 'tasks', sort: 2);
        // Decision 8: „Blockiert durch“ only inside a project or group.
        $b->forceFill(['group_id' => \App\Models\TaskGroup::forceCreate(['user_id' => $this->user->id, 'name' => 'Vortrag', 'list' => 'tasks'])->id])->save();
        app(FocusSession::class)->start($this->user, $a->id);
        $index = array_search($b->id, app(FocusSession::class)->current($this->user)->plan, true);

        $board = Livewire::test(Board::class)
            ->call('removeFromPlan', $b->id, 'blocked', ['title' => 'Folien holen'])
            ->assertHasNoErrors()
            ->assertSee(__('shell.undo'));

        $blocker = Task::where('title', 'Folien holen')->sole();
        $state = app(FocusSession::class)->current($this->user);
        $this->assertSame($blocker->id, $state->plan[$index], 'the blocker takes the freed place');
        $this->assertNotContains($b->id, $state->plan);
        $this->assertSame($blocker->id, $b->fresh()->waits_on_id);

        $board->call('undoPlanRemoval')->assertSet('notice', __('focus.notice.undone'));

        $state = app(FocusSession::class)->current($this->user);
        $this->assertSame($b->id, $state->plan[$index]);
        $this->assertNotContains($blocker->id, $state->plan);
        $this->assertNull($b->fresh()->waits_on_id);
        $this->assertSoftDeleted($blocker);
    }

    public function test_a_reason_with_missing_detail_shows_the_error_at_its_field_and_changes_nothing(): void
    {
        $a = $this->task('A', 'tasks', sort: 0);
        $b = $this->task('B', 'tasks', sort: 1);
        app(FocusSession::class)->start($this->user, $a->id);

        Livewire::test(Board::class)
            ->call('removeFromPlan', $b->id, 'waiting', ['note' => 'Anna'])
            ->assertHasErrors('reason.days');

        $this->assertContains($b->id, app(FocusSession::class)->current($this->user)->plan);
        $this->assertNull($b->fresh()->snoozed_until);
    }

    public function test_a_longer_length_says_what_it_planned_in(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-09 22:00', 'Europe/Zurich'));
        $this->user->forceFill(['focus_pomodoro' => false])->save();
        $a = $this->task('A', 'tasks', Size::Short, sort: 0);
        foreach (range(1, 4) as $i) {
            $this->task("T{$i}", 'tasks', Size::Short, sort: $i);
        }
        app(FocusSession::class)->start($this->user, $a->id);
        $before = count(app(FocusSession::class)->current($this->user)->plan);

        $board = Livewire::test(Board::class)->call('setLength', 120);

        $added = count(app(FocusSession::class)->current($this->user)->plan) - $before;
        $this->assertGreaterThan(0, $added);
        $board->assertSet('notice', __('focus.length.set', ['length' => '2 h']).' '.trans_choice('focus.length.topped_up', $added, ['count' => $added]));
    }

    public function test_taking_out_the_current_task_names_what_comes_next(): void
    {
        $a = $this->task('Erstes', 'tasks', sort: 0);
        $b = $this->task('Zweites', 'tasks', sort: 1);
        app(FocusSession::class)->start($this->user, $a->id);

        Livewire::test(Board::class)
            ->call('removeFromPlan', $a->id)
            ->assertSet('notice', __('focus.notice.removed', ['title' => 'Erstes']).' '.__('focus.plan.continues', ['title' => 'Zweites']))
            ->assertDispatched('plan-removed');
    }

    public function test_undo_after_done_brings_the_task_back_into_the_session(): void
    {
        $a = $this->task('Erstes', 'tasks', sort: 0);
        $b = $this->task('Zweites', 'tasks', sort: 1);
        app(FocusSession::class)->start($this->user, $a->id);

        $board = Livewire::test(Board::class)->call('done');
        $this->assertSame($b->id, app(FocusSession::class)->current($this->user)->taskId);

        $board->call('undoDone');

        $state = app(FocusSession::class)->current($this->user);
        $this->assertSame($a->id, $state->taskId, 'the undone task runs again');
        $this->assertSame($b->id, $state->plan[0], 'what followed goes back on top');
        $this->assertFalse($a->fresh()->is_completed);
    }

    public function test_do_now_keeps_only_what_the_task_that_steps_back_still_needs(): void
    {
        $a = $this->task('Erstes', 'tasks', Size::Short, sort: 0);
        $b = $this->task('Zweites', 'tasks', Size::Short, sort: 1);
        app(FocusSession::class)->start($this->user, $a->id);

        $this->travel(10)->minutes();
        Livewire::test(Board::class)->call('switchPlan', $b->id);

        $state = app(FocusSession::class)->current($this->user);
        $this->assertSame($b->id, $state->taskId);
        $this->assertSame(15, $state->minutesFor($a->id), '25 planned, 10 worked');
    }

    public function test_a_current_task_past_its_minutes_says_by_how_much(): void
    {
        $a = $this->task('Erstes', 'tasks', Size::Quick, sort: 0);
        app(FocusSession::class)->start($this->user, $a->id);
        app(FocusSession::class)->setPlanMinutes($this->user, $a->id, 5);

        $this->travel(8)->minutes();

        $plan = app(FocusSession::class)->plan($this->user);
        $this->assertSame(3, $plan->currentOverMinutes);
        Livewire::test(Board::class)->assertSee(__('focus.plan.current_over', ['minutes' => 3]));
    }

    public function test_a_wait_of_a_week_has_no_double_period(): void
    {
        $a = $this->task('A', 'tasks', sort: 0);
        $b = $this->task('Offerte', 'tasks', sort: 1);
        app(FocusSession::class)->start($this->user, $a->id);

        $board = Livewire::test(Board::class)->call('removeFromPlan', $b->id, 'waiting', ['days' => 7]);

        $this->assertStringNotContainsString('..', $board->get('notice'));
    }

    public function test_taking_out_the_last_task_ends_the_session_and_says_so(): void
    {
        $a = $this->task('Allein', 'tasks', sort: 0);
        app(FocusSession::class)->start($this->user, $a->id);

        Livewire::test(Board::class)
            ->call('removeFromPlan', $a->id, 'not_today')
            ->assertSee(__('focus.plan.session_over'));

        $this->assertSame(Phase::Idle, app(FocusSession::class)->current($this->user)->phase);
        $this->assertSame('2026-11-10', $a->fresh()->snoozed_until->toDateString());
    }

    public function test_a_plan_edit_after_the_session_ended_elsewhere_says_so(): void
    {
        $a = $this->task('A', 'tasks');
        app(FocusSession::class)->start($this->user, $a->id);
        $board = Livewire::test(Board::class);
        app(FocusSession::class)->stop($this->user);

        $board->call('addToPlan', $this->task('B', 'tasks')->id)->assertSet('notice', __('shell.errors.session_gone'));
    }

    public function test_the_free_timer_reading_is_remembered_and_the_length_can_be_set(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-09 22:00', 'Europe/Zurich'));
        $this->user->forceFill(['focus_pomodoro' => false])->save();
        app(FocusSession::class)->start($this->user, $this->task('A', 'tasks')->id);

        Livewire::test(Board::class)
            ->assertSee(__('focus.length.question'))
            ->call('setLength', 60)
            ->assertSet('notice', __('focus.length.set', ['length' => '1 h']))
            ->call('setCountsUp', true);

        $this->assertSame(60, app(FocusSession::class)->current($this->user)->targetMinutes);

        // Back into the block (19:30–21:30): only while it runs.
        $this->travelTo(CarbonImmutable::parse('2026-11-09 21:00', 'Europe/Zurich'));
        Livewire::test(Board::class)
            ->assertSee(__('focus.length.until_block', ['time' => '21:30']))
            ->call('setLengthToBlock')
            ->assertSet('notice', __('focus.length.set_block', ['time' => '21:30']));
        $state = app(FocusSession::class)->current($this->user);
        $this->assertNull($state->targetMinutes);
        $this->assertSame(CarbonImmutable::parse('2026-11-09 21:30', 'Europe/Zurich')->getTimestamp(), $state->blockEndsAt);
        $this->travelTo(CarbonImmutable::parse('2026-11-09 22:00', 'Europe/Zurich'));

        $this->assertTrue($this->user->fresh()->focus_timer_up);
    }

    public function test_due_soon_starts_from_the_board_and_plans_in_during_a_session(): void
    {
        $due = $this->task('Abgabe Freitag', 'tasks', hard: '2026-11-13', sort: 3);
        $this->task('A', 'tasks', sort: 0);

        $html = $this->get('/board')->assertOk()->getContent();
        $this->assertStringContainsString('data-due-soon', $html);
        $this->assertStringContainsString('data-due-loading', $html, 'read only once the panel opens');

        Livewire::test(Board::class)
            ->set('dueOpen', true)
            ->assertSee('Abgabe Freitag')
            ->assertSee(__('focus.due.start'))
            ->call('takeDue', $due->id);
        $this->assertSame($due->id, app(FocusSession::class)->current($this->user)->taskId, 'idle: it starts');

        app(FocusSession::class)->stop($this->user);
        $other = $this->task('Anderes', 'tasks', sort: 1);
        app(FocusSession::class)->start($this->user, $other->id);
        if (in_array($due->id, app(FocusSession::class)->current($this->user)->plan, true)) {
            app(FocusSession::class)->removeFromPlan($this->user, $due->id);
        }

        Livewire::test(Board::class)->call('takeDue', $due->id);
        $this->assertContains($due->id, app(FocusSession::class)->current($this->user)->plan, 'in a session: it is planned in');
    }

    public function test_board_rows_say_why_a_task_is_set_aside(): void
    {
        $blocker = $this->task('Daten holen', 'todos');
        $waiting = $this->task('Auswertung', 'tasks');
        $waiting->forceFill(['waits_on_id' => $blocker->id])->save();
        $resting = $this->task('Offerte', 'tasks');
        $resting->forceFill(['snoozed_until' => '2026-11-12', 'waiting_for' => 'Anna'])->save();

        $this->get('/board')->assertOk()
            ->assertSee(__('focus.row.waits_on', ['title' => 'Daten holen']), false)
            ->assertSee(__('focus.row.waiting_for', ['note' => 'Anna', 'day' => 'Donnerstag']), false);
    }

    public function test_a_set_aside_task_can_be_brought_back_from_its_row_menu_and_that_is_undoable(): void
    {
        $blocker = $this->task('Daten holen', 'todos');
        $waiting = $this->task('Auswertung', 'tasks');
        $waiting->forceFill(['waits_on_id' => $blocker->id, 'snoozed_until' => '2026-11-12', 'waiting_for' => 'Anna'])->save();

        $this->get('/board')->assertOk()->assertSee('data-item-wake', false)->assertSee(__('focus.row.wake'));

        $editor = Livewire::test(ItemEditor::class)
            ->dispatch('item-wake', id: $waiting->id)
            ->assertSee(__('focus.notice.woken', ['title' => 'Auswertung']));
        $fresh = $waiting->fresh();
        $this->assertNull($fresh->waits_on_id);
        $this->assertNull($fresh->snoozed_until);

        $editor->call('undoLast');
        $fresh = $waiting->fresh();
        $this->assertSame($blocker->id, $fresh->waits_on_id);
        $this->assertSame('2026-11-12', $fresh->snoozed_until->toDateString());
        $this->assertSame('Anna', $fresh->waiting_for);
    }

    public function test_the_settings_card_switches_the_mode_and_the_reading(): void
    {
        $this->get('/board/settings')->assertOk()->assertSee(__('focus.settings.title'));

        Livewire::test(FocusSettings::class)
            ->assertSet('pomodoro', true)
            ->call('setPomodoro', false)
            ->assertSee(__('focus.settings.display_label'))
            ->assertDispatched('focus-saved')
            ->call('setCountsUp', true)
            ->assertDispatched('focus-saved');

        $fresh = $this->user->fresh();
        $this->assertFalse($fresh->focus_pomodoro);
        $this->assertTrue($fresh->focus_timer_up);
    }

    private function task(string $title, string $list, ?Size $size = null, int $sort = 0, ?string $hard = null): Task
    {
        return Task::forceCreate(['user_id' => $this->user->id, 'title' => $title, 'list' => $list, 'size' => $size, 'sort_order' => $sort, 'board_position' => $sort, 'hard_deadline' => $hard]);
    }
}
