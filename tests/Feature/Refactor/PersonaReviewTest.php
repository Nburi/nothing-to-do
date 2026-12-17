<?php

namespace Tests\Feature\Refactor;

use App\Livewire\Shell\Board;
use App\Livewire\Shell\InboxSort;
use App\Livewire\Shell\RecentlyDeleted;
use App\Models\EventCategory;
use App\Models\Task;
use App\Models\User;
use App\Planning\Size;
use App\Services\FocusSession;
use App\Services\Planning\DueSoon;
use App\Services\Planning\SetAside;
use App\Services\Planning\WeekPlanEditor;
use App\Shell\TaskFace;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Fixes from the persona review of 2026-12-17 (docs/steps/persona-review.md).
 *
 * Week plan Mon–Fri: Deep work (pomodoro) 19:30–21:30, Zurich. Monday 9 November 2026, 20:00.
 */
class PersonaReviewTest extends TestCase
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
    }

    private function task(string $title, string $list = 'tasks', array $attrs = []): Task
    {
        return Task::forceCreate(array_merge(['user_id' => $this->user->id, 'title' => $title, 'list' => $list, 'size' => Size::Short], $attrs));
    }

    /** @return array<string, array{date: string, hard: bool, for: ?string}> */
    private function due(): array
    {
        $out = [];
        foreach (app(DueSoon::class)->for($this->user) as $group) {
            foreach ($group['tasks'] as $row) {
                $out[$row['task']->title] = ['date' => $row['date'], 'hard' => $row['hard'], 'for' => $row['for']?->title];
            }
        }

        return $out;
    }

    /** R0a F4d: a blocker is listed in „Demnächst fällig“ with the deadline of what waits on it, along a chain too. */
    public function test_r0a_a_blocker_carries_the_waiting_tasks_deadline_into_demnaechst_faellig(): void
    {
        $race = $this->task('Wettkampfanmeldung', attrs: ['hard_deadline' => '2026-11-11']);
        $fee = $this->task('Startgeld überweisen', 'todos', ['size' => Size::Quick, 'soft_deadline' => '2026-11-14']);
        $card = $this->task('Karte freischalten', 'todos', ['size' => Size::Quick]);
        $race->forceFill(['waits_on_id' => $fee->id])->save();
        $fee->forceFill(['waits_on_id' => $card->id])->save();

        $due = $this->due();

        $this->assertSame(['date' => '2026-11-11', 'hard' => true, 'for' => null], $due['Wettkampfanmeldung']);
        $this->assertSame(['date' => '2026-11-11', 'hard' => true, 'for' => 'Wettkampfanmeldung'], $due['Startgeld überweisen'], 'the earlier hard date wins over its own soft one');
        $this->assertSame(['date' => '2026-11-11', 'hard' => true, 'for' => 'Wettkampfanmeldung'], $due['Karte freischalten'], 'along the chain');

        Livewire::actingAs($this->user)->test(Board::class)->set('dueOpen', true)
            ->assertSee('damit „Wettkampfanmeldung“ weitergeht');
    }

    /** R0a F4d: a blocker whose own deadline is earlier keeps it; a done waiter passes nothing on. */
    public function test_r0a_a_blockers_own_earlier_deadline_stays_and_done_waiters_carry_nothing(): void
    {
        $paper = $this->task('Vortrag', attrs: ['soft_deadline' => '2026-11-13']);
        $slides = $this->task('Folien', attrs: ['hard_deadline' => '2026-11-10']);
        $paper->forceFill(['waits_on_id' => $slides->id])->save();
        $old = $this->task('Alte Sache', attrs: ['hard_deadline' => '2026-11-10', 'is_completed' => true, 'completed_at' => now()]);
        $free = $this->task('Freie Sache');
        $old->forceFill(['waits_on_id' => $free->id])->save();

        $due = $this->due();

        $this->assertSame(['date' => '2026-11-10', 'hard' => true, 'for' => null], $due['Folien']);
        $this->assertArrayNotHasKey('Freie Sache', $due);
    }

    /** R0a finding 3: a blocked or set-aside task in „Demnächst fällig“ offers no „In diese Sitzung“ / Starten. */
    public function test_r0a_a_blocked_task_offers_no_start_in_demnaechst_faellig(): void
    {
        $race = $this->task('Wettkampfanmeldung', attrs: ['hard_deadline' => '2026-11-11']);
        $fee = $this->task('Startgeld überweisen', 'todos', ['size' => Size::Quick]);
        $race->forceFill(['waits_on_id' => $fee->id])->save();

        $html = Livewire::actingAs($this->user)->test(Board::class)->set('dueOpen', true)->html();

        $this->assertStringContainsString('wartet auf „Startgeld überweisen“', $html);
        $this->assertStringNotContainsString('aria-label="„Wettkampfanmeldung“ jetzt starten"', $html);
        $this->assertStringContainsString('aria-label="„Startgeld überweisen“ jetzt starten"', $html);
    }

    /** R0a finding 2: in its last minute the plan still says „noch 1 min“, not „Zeit um“, while the timer runs. */
    public function test_r0a_the_plan_says_time_up_only_when_the_timer_does(): void
    {
        $this->user->forceFill(['focus_pomodoro' => false])->save();
        $a = $this->task('A', 'todos', ['size' => Size::Quick]);
        $sessions = app(FocusSession::class);
        $sessions->start($this->user, $a->id);
        $s = $sessions->setLength($this->user->fresh(), 25);

        $this->travel(24 * 60 + 43)->seconds();
        $this->assertSame(1, $sessions->plan($this->user->fresh(), $sessions->current($this->user->fresh()))->workMinutesLeft);

        $this->travel(20)->seconds();
        $this->assertSame(0, $sessions->plan($this->user->fresh(), $sessions->current($this->user->fresh()))->workMinutesLeft);
    }

    /** R0b-1: the „Konto löschen“ dialog lies above its backdrop (Tailwind 4: `transform` alone makes no layer any more). */
    public function test_r0b_the_delete_dialog_lies_above_its_backdrop(): void
    {
        $this->actingAs($this->user)->get('/profile')
            ->assertOk()
            ->assertSee('class="relative mb-6 transform overflow-hidden rounded-card', false);
    }

    /** R0b-2: an account of the hub (no password here) is not asked for a password in the delete dialog. */
    public function test_r0b_a_hub_account_is_not_asked_for_a_password_when_deleting(): void
    {
        $hub = User::factory()->create(['hub_sub' => 'hub-42', 'hub_password_unset' => true]);

        $this->actingAs($hub)->get('/profile')->assertOk()
            ->assertDontSee('Gib dein Passwort ein, um das Löschen zu bestätigen.')
            ->assertSee('name="email" type="email"', false);
        $this->actingAs($this->user)->get('/profile')->assertOk()
            ->assertSee('Gib dein Passwort ein, um das Löschen zu bestätigen.');
    }

    /** R0b-4: the open app switcher lifts its bar above the phone tab bar (source pin; the switcher needs a hub). */
    public function test_r0b_the_open_switcher_lifts_its_bar_above_the_tab_bar(): void
    {
        $this->assertStringContainsString(':data-open="open"', file_get_contents(resource_path('views/shell/family-apps.blade.php')));
        $this->assertStringContainsString('header:has([data-family-apps][data-open="true"])', file_get_contents(resource_path('css/app.css')));
    }

    /** R1d M1: „Wartet auf …“ never lets a task sleep past its hard deadline; it comes back on that day. */
    public function test_r1_waiting_never_sleeps_past_a_hard_deadline(): void
    {
        $journal = $this->task('Lehrjournal', attrs: ['hard_deadline' => '2026-11-10']);
        $soft = $this->task('Vortrag', attrs: ['soft_deadline' => '2026-11-10']);

        $record = app(SetAside::class)->apply($this->user, $journal->id, 'waiting', ['days' => 3]);
        $this->assertSame('2026-11-10', $journal->fresh()->snoozed_until->toDateString());
        $this->assertTrue($record['capped'] ?? false);

        app(SetAside::class)->apply($this->user, $soft->id, 'waiting', ['days' => 3]);
        $this->assertSame('2026-11-12', $soft->fresh()->snoozed_until->toDateString(), 'a soft date does not hold it back');
        $this->assertNotSame(__('focus.notice.waiting_deadline'), 'focus.notice.waiting_deadline');
    }

    /** R1d M5: a plan that just fits the session is not „1 min mehr geplant“ seconds after the start. */
    public function test_r1_a_plan_that_fits_is_not_over_a_few_seconds_in(): void
    {
        $this->user->forceFill(['focus_pomodoro' => false])->save();
        $a = $this->task('A', 'todos', ['size' => Size::Quick]);
        $sessions = app(FocusSession::class);
        $sessions->start($this->user, $a->id);
        $sessions->setLength($this->user->fresh(), 25);

        $this->travel(15)->seconds();
        $plan = $sessions->plan($this->user->fresh(), $sessions->current($this->user->fresh()));

        $this->assertSame(25, $plan->workMinutesLeft);
        $this->assertSame(0, $plan->overBy());
    }

    /** R1d M7: outside blocks an account without any block hears how to get suggestions, with a link to the week plan. */
    public function test_r1_an_account_without_blocks_is_told_how_to_get_suggestions(): void
    {
        $fresh = User::factory()->create(['timezone_offset' => 1, 'timezone_auto_dst' => true]);
        Task::forceCreate(['user_id' => $fresh->id, 'title' => 'Erste Aufgabe', 'list' => 'tasks', 'size' => Size::Short]);

        // Decision 5: without a block the board is a plain list, with a quiet way to the week plan.
        Livewire::actingAs($fresh)->test(Board::class)
            ->assertSeeHtml('data-list-only')
            ->assertSee('Wochenplan öffnen')
            ->assertDontSee('Der Rest des Abends gehört dir.');

        // With the time tools switched on it explains how to get suggestions, as before.
        $fresh->forceFill(['show_time_tools' => true])->save();
        Livewire::actingAs($fresh)->test(Board::class)
            ->assertSeeHtml('data-no-plan')
            ->assertSee('Du hast noch keine Fokuszeit.')
            ->assertSee('Wochenplan öffnen');

        $this->travelTo(CarbonImmutable::parse('2026-11-13 23:00', 'Europe/Zurich'));
        Livewire::actingAs($this->user)->test(Board::class)->assertDontSeeHtml('data-no-plan');
    }

    /**
     * R1m H1: a deleted task can be taken back from Einstellungen › „Zuletzt gelöscht“ for 30 days, not only from the
     * toast; it comes back where it was. Done tasks, older ones and other people's are not listed.
     */
    public function test_r1m_a_deleted_task_can_be_restored_from_the_settings(): void
    {
        $gone = $this->task('Lange Notiz', 'todos', ['size' => Size::Quick]);
        $gone->delete();
        $old = $this->task('Uralt');
        $old->delete();
        $old->forceFill(['deleted_at' => now()->subDays(31)])->saveQuietly();
        $done = $this->task('Erledigt und weg', attrs: ['is_completed' => true, 'completed_at' => now()]);
        $done->delete();
        $other = Task::forceCreate(['user_id' => User::factory()->create()->id, 'title' => 'Fremd', 'list' => 'tasks']);
        $other->delete();

        $this->actingAs($this->user)->get('/board/settings')->assertOk()->assertSee('Zuletzt gelöscht');

        $panel = Livewire::actingAs($this->user)->test(RecentlyDeleted::class)
            ->assertSee('Lange Notiz')
            ->assertDontSee('Uralt')
            ->assertDontSee('Erledigt und weg')
            ->assertDontSee('Fremd');

        $panel->call('restore', $gone->id)
            ->assertSee('„Lange Notiz“ ist wieder da, bei To-Dos.')
            ->assertSeeHtml('data-trash-empty');
        $this->assertFalse($gone->fresh()->trashed());
        $this->assertSame('todos', $gone->fresh()->list);

        $panel->call('restore', $other->id)->assertSee('Diese Aufgabe ist schon zurück oder endgültig gelöscht.');
        $this->assertTrue(Task::withTrashed()->find($other->id)->trashed());
    }

    /** R3d-3: „Kleiner einstufen“ (was „Kleiner machen“, read as „minimise“) changes the size with „Rückgängig“. */
    public function test_r3_sizing_down_can_be_undone(): void
    {
        $exam = $this->task('Mathe-Prüfung', attrs: ['size' => Size::Long]);

        $board = Livewire::actingAs($this->user)->test(Board::class)
            ->call('shrink', $exam->id)
            ->assertSet('notice', 'Jetzt als Short eingestuft.')
            ->assertSeeHtml('data-shrink-undo');
        $this->assertSame(Size::Short, $exam->fresh()->size);

        $board->call('undoShrink')->assertSet('notice', 'Wieder als Long eingestuft.')->assertSet('shrinkUndo', null);
        $this->assertSame(Size::Long, $exam->fresh()->size);
        $this->assertSame('Kleiner einstufen', __('shell.shrink'));
    }

    /** R3d-4: a failed action's toast does not show the ✓ of a success (source pin; the toast is Alpine). */
    public function test_r3_a_failure_toast_has_no_success_check(): void
    {
        $this->assertStringContainsString('x-show="! $store.capture.error"', file_get_contents(resource_path('views/shell/capture-sheet.blade.php')));
        $this->assertStringContainsString('this.error = true;', file_get_contents(resource_path('js/app.js')));
    }

    /** R3m-1: „Zuletzt gelöscht“ shows when it was deleted in the person's time, not UTC. */
    public function test_r3m_the_deletion_time_is_the_persons_time(): void
    {
        $velo = $this->task('Velo-Schlauch flicken', 'todos', ['size' => Size::Quick]);
        $this->travelTo(CarbonImmutable::parse('2026-12-17 04:16', 'Europe/Zurich'));
        $velo->delete();

        Livewire::actingAs($this->user)->test(RecentlyDeleted::class)
            ->assertSee('gelöscht am 17. Dez, 04:16')
            ->assertDontSee('03:16');
    }

    /** R0a, R1, R3: „Session beenden“ says that the session ended and that the task begun stays open. */
    public function test_ending_a_session_says_what_happened(): void
    {
        $a = $this->task('Bericht', 'tasks');

        Livewire::actingAs($this->user)->test(Board::class)
            ->call('start', $a->id)
            ->call('stop')
            ->assertSet('notice', 'Session beendet. „Bericht“ bleibt offen.');
        $this->assertFalse($a->fresh()->is_completed);
    }

    /** R4 Schülerin: the hub opens the app at /board, so a signed-out person lands on the login with the hub button. */
    public function test_r4_the_hub_opens_the_app_at_the_board(): void
    {
        $this->assertStringEndsWith('/board', config('hub-client.manifest.app.start_url'));
        $this->get('/board')->assertRedirect(route('login'));
    }

    /** R4 Schülerin: with deadlines but no block at all the board says what is missing, not „2 Sessions fehlen“. */
    public function test_r4_deadlines_without_any_block_lead_to_the_week_plan(): void
    {
        $fresh = User::factory()->create(['timezone_offset' => 1, 'timezone_auto_dst' => true]);
        Task::forceCreate(['user_id' => $fresh->id, 'title' => 'Mathe-Serie 7', 'list' => 'tasks', 'size' => Size::Long, 'hard_deadline' => '2026-11-10']);

        Livewire::actingAs($fresh)->test(Board::class)
            ->assertSeeHtml('data-crunch-line="no-plan"')
            ->assertSee('Für deine Deadlines ist noch keine Fokuszeit geplant')
            ->assertDontSee('Sessions fehlen');
    }

    /** R4 Erwachsener: a date set on an Inbox item shows on its card (still no size there). */
    public function test_r4_a_date_on_an_inbox_item_shows_on_its_card(): void
    {
        $tax = $this->task('Steuererklärung', 'inbox', ['size' => null, 'hard_deadline' => '2027-03-31']);
        $plain = $this->task('Garage aufräumen', 'inbox', ['size' => null]);

        $this->assertStringContainsString('31.3.', TaskFace::meta($tax));
        $this->assertStringNotContainsString('Short', TaskFace::meta($tax));
        $this->assertSame('', TaskFace::meta($plain));
    }

    /** R4 (three personas): a click on a card's text opens Bearbeiten; buttons inside keep their own click. */
    public function test_r4_a_click_on_a_cards_text_opens_the_editor(): void
    {
        $task = $this->task('Mathe-Prüfung', attrs: ['size' => Size::Long]);

        Livewire::actingAs($this->user)->test(Board::class)
            ->assertSeeHtml("Livewire.dispatch('item-edit', { id: {$task->id} })")
            ->assertSeeHtml('data-item-open');
    }

    /** R4 Lehrling: a pomodoro session says where to work without the 25-minute rhythm; a free one does not. */
    public function test_r4_a_pomodoro_session_points_to_the_rhythm_switch(): void
    {
        $task = $this->task('Mathe-Prüfung', attrs: ['size' => Size::Long]);

        Livewire::actingAs($this->user)->test(Board::class)->call('start', $task->id)
            ->assertSee('Lieber ohne 25-Minuten-Takt? Umstellen')
            ->call('stop');

        $this->user->forceFill(['focus_pomodoro' => false])->save();
        Livewire::actingAs($this->user->fresh())->test(Board::class)->call('start', $task->id)
            ->assertDontSee('Lieber ohne 25-Minuten-Takt? Umstellen');
    }

    /**
     * R2: „Rückgängig“ after „Kleiner einstufen“ did nothing in the browser: a public property and a method shared a
     * name, and wire:click found the property. No Livewire component of the shell may do that.
     */
    public function test_r2_no_shell_component_has_a_property_named_like_a_method(): void
    {
        foreach (glob(app_path('Livewire/Shell/*.php')) as $file) {
            $class = 'App\\Livewire\\Shell\\'.basename($file, '.php');
            $reflection = new \ReflectionClass($class);
            $methods = array_map(fn ($m) => strtolower($m->getName()), $reflection->getMethods(\ReflectionMethod::IS_PUBLIC));
            foreach ($reflection->getProperties(\ReflectionProperty::IS_PUBLIC) as $property) {
                $this->assertNotContains(strtolower($property->getName()), $methods, "{$class}::\${$property->getName()} shares its name with a method");
            }
        }
    }

    /** R2: sorting an Inbox item keeps the date, area and first step set on it before (the form starts from them). */
    public function test_r2_sorting_keeps_what_was_set_on_the_inbox_item(): void
    {
        $tax = $this->task('Steuererklärung', 'inbox', ['size' => null, 'hard_deadline' => '2026-11-20', 'first_step' => 'Belege suchen']);

        Livewire::actingAs($this->user)->test(InboxSort::class)->call('start')
            ->assertSet('hardDeadline', '2026-11-20')
            ->assertSet('firstStep', 'Belege suchen')
            ->assertSet('more', true)
            ->set('list', 'tasks')
            ->call('place')
            ->assertHasNoErrors();

        $tax = $tax->fresh();
        $this->assertSame('tasks', $tax->list);
        $this->assertSame('2026-11-20', $tax->hard_deadline->toDateString());
        $this->assertSame('Belege suchen', $tax->first_step);
    }
}
