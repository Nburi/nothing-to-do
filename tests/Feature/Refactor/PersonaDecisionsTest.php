<?php

namespace Tests\Feature\Refactor;

use App\Livewire\Shell\Board;
use App\Livewire\Shell\Crunch;
use App\Models\Area;
use App\Models\EventCategory;
use App\Models\EventTemplate;
use App\Models\Task;
use App\Models\User;
use App\Planning\Session\Phase;
use App\Planning\Session\SessionState;
use App\Planning\Size;
use App\Services\FocusSession;
use App\Services\Planning\CrunchOverview;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Niels' decisions 1–3 from the persona review (docs/steps/persona-decisions.md):
 * 1. a crunch whose late work sits in an area no work category takes says so and offers to link one;
 * 2. „Session beenden“ can be taken back;
 * 3. a running pomodoro session turns free at once, and free sessions can be 15 or 20 minutes.
 */
class PersonaDecisionsTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private EventCategory $deep;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('de');
        $this->travelTo(CarbonImmutable::parse('2026-11-09 08:00', 'Europe/Zurich')); // a Monday
        $this->user = User::factory()->create(['timezone_offset' => 1, 'timezone_auto_dst' => true]);
        $this->deep = EventCategory::factory()->for($this->user)->pomodoro()->create(['name' => 'BM lernen']);
        EventTemplate::factory()->for($this->user)->create([
            'category_id' => $this->deep->id, 'is_recurring' => true, 'recurrence' => '1,2,3,4,5',
            'default_start' => '19:30', 'duration' => 120,
        ]);
    }

    private function task(string $title, array $attributes = []): Task
    {
        return Task::factory()->for($this->user)->create(['title' => $title, 'list' => 'tasks', ...$attributes]);
    }

    // ---- 1: the crunch names the area without work time ------------------------------------------

    public function test_a_crunch_in_an_area_no_category_takes_names_it_and_offers_no_wrong_more_time(): void
    {
        $lehre = Area::factory()->for($this->user)->create(['name' => 'Lehre']);
        $this->task('Lerndokumentation', ['size' => Size::Block, 'duration_minutes' => 350, 'hard_deadline' => '2026-11-11', 'area_id' => $lehre->id]);

        $view = (new CrunchOverview)->for($this->user);
        $this->assertTrue($view->hasCrunch());
        $this->assertSame([['id' => $lehre->id, 'name' => 'Lehre']], $view->unserved);
        $this->assertNull($view->moreTime, 'a block in „BM lernen“ cannot take work from „Lehre“');
        $this->assertSame('Lehre', $view->unservedArea($lehre->id));

        Livewire::actingAs($this->user)->test(Crunch::class)->call('openScreen')
            ->assertSee('data-crunch-unserved', false)
            ->assertSee('„Lehre“')
            ->call('linkArea', $this->deep->id, $lehre->id)
            ->assertSee('Rückgängig');

        $this->assertSame([$lehre->id], $this->deep->fresh()->areas->pluck('id')->all());
        $this->assertSame([], (new CrunchOverview)->for($this->user)->unserved);

        Livewire::actingAs($this->user)->test(Crunch::class)->call('openScreen')
            ->call('linkArea', $this->deep->id, $lehre->id)
            ->call('undoAt', 0);
        $this->assertSame([], $this->deep->fresh()->areas->pluck('id')->all(), 'Rückgängig takes the link back');
    }

    public function test_more_time_comes_only_in_a_category_that_takes_the_area(): void
    {
        $schule = Area::factory()->for($this->user)->create(['name' => 'Schule']);
        $other = EventCategory::factory()->for($this->user)->pomodoro()->create(['name' => 'Schule']);
        $other->syncAreas([$schule->id]);
        $this->task('Aufsatz', ['size' => Size::Block, 'duration_minutes' => 350, 'hard_deadline' => '2026-11-11', 'area_id' => $schule->id]);

        $view = (new CrunchOverview)->for($this->user);
        $this->assertSame([], $view->unserved);
        $this->assertSame($other->id, $view->moreTime['categoryId'] ?? null);
    }

    public function test_someone_elses_area_or_a_plain_category_cannot_be_linked(): void
    {
        $foreign = Area::factory()->create(['name' => 'Fremd']);
        $plain = EventCategory::factory()->for($this->user)->create(['name' => 'Termin', 'pomodoro_enabled' => false]);
        $mine = Area::factory()->for($this->user)->create(['name' => 'Lehre']);

        Livewire::actingAs($this->user)->test(Crunch::class)->call('openScreen')
            ->call('linkArea', $this->deep->id, $foreign->id)
            ->call('linkArea', $plain->id, $mine->id);

        $this->assertSame(0, $this->deep->fresh()->areas()->count());
        $this->assertSame(0, $plain->fresh()->areas()->count());
    }

    // ---- 2: „Session beenden“ can be taken back ------------------------------------------------

    public function test_a_stopped_session_runs_on_with_its_plan_after_rueckgaengig(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-09 20:00', 'Europe/Zurich'));
        $a = $this->task('Bericht', ['size' => Size::Long]);
        $b = $this->task('Mails', ['size' => Size::Quick]);
        $focus = app(FocusSession::class);
        $focus->start($this->user, $a->id);
        $focus->addToPlan($this->user, $b->id);
        $this->travel(10)->minutes();

        $board = Livewire::actingAs($this->user)->test(Board::class)
            ->call('stop')
            ->assertSee('data-stop-undo', false)
            // Review R4 Luca: the toast goes, a quiet „weitermachen“ stays for ten minutes.
            ->assertSee('data-stop-resume', false)->assertSee('„Bericht“ weitermachen');
        $this->assertSame(Phase::Idle, $focus->current($this->user)->phase);

        $this->travel(2)->minutes();
        $board->call('undoStop')->assertSet('notice', 'Die Session läuft weiter.');

        $state = $focus->current($this->user);
        $this->assertSame(Phase::Work, $state->phase);
        $this->assertSame($a->id, $state->taskId);
        $this->assertContains($b->id, $state->plan);
        $worked = intdiv((new \App\Planning\Session\SessionEngine('+01:00'))->workedSeconds($state, CarbonImmutable::now()), 60);
        $this->assertSame(10, $worked, 'the two stopped minutes count as a pause');
    }

    public function test_a_session_ended_while_paused_comes_back_paused_and_says_so(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-09 20:00', 'Europe/Zurich'));
        $a = $this->task('Bericht', ['size' => Size::Long]);
        $focus = app(FocusSession::class);
        $focus->start($this->user, $a->id);
        $this->travel(5)->minutes();
        $focus->pause($this->user);

        Livewire::actingAs($this->user)->test(Board::class)
            ->call('stop')
            ->call('undoStop')
            ->assertSet('notice', 'Die Session ist zurück, pausiert. Mit „Weiter“ läuft sie.');
        $this->assertTrue($focus->current($this->user)->isPaused());
    }

    public function test_the_undo_does_not_override_a_new_session_or_come_back_much_later(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-09 20:00', 'Europe/Zurich'));
        $a = $this->task('Bericht', ['size' => Size::Long]);
        $b = $this->task('Lesen', ['size' => Size::Long]);
        $focus = app(FocusSession::class);

        $focus->start($this->user, $a->id);
        $record = $focus->stopForUndo($this->user);
        $focus->start($this->user, $b->id);
        $this->assertFalse($focus->undoStop($this->user, $record));
        $this->assertSame($b->id, $focus->current($this->user)->taskId);

        // Another session ran and ended in between: the old one does not come back over it.
        $focus->stop($this->user);
        $this->assertFalse($focus->undoStop($this->user, $record));
        $this->assertSame(Phase::Idle, $focus->current($this->user)->phase);

        $focus->stop($this->user);
        $focus->start($this->user, $a->id);
        $record = $focus->stopForUndo($this->user);
        $this->travel(FocusSession::UNDO_STOP_MINUTES + 1)->minutes();
        $this->assertFalse($focus->undoStop($this->user, $record));
        $this->assertSame(Phase::Idle, $focus->current($this->user)->phase);
    }

    // ---- 3: a pomodoro session turns free, and 15 / 20 minutes ----------------------------------

    public function test_a_running_pomodoro_session_goes_on_free_at_once(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-09 20:00', 'Europe/Zurich'));
        $a = $this->task('Bericht', ['size' => Size::Long]);
        $focus = app(FocusSession::class);
        $focus->start($this->user, $a->id);
        $this->travel(5)->minutes();

        Livewire::actingAs($this->user)->test(Board::class)
            ->assertSee('data-go-free', false)
            ->call('goFree')
            ->assertSet('notice', 'Die Session läuft jetzt frei weiter, ohne Pausen.');

        $state = $focus->current($this->user);
        $this->assertSame(SessionState::FREE, $state->mode);
        $this->assertSame(Phase::Work, $state->phase);
        $this->assertSame($a->id, $state->taskId);
        $this->assertNotFalse($this->user->fresh()->focus_pomodoro, 'only this session: the setting stays');

        // 40 minutes later there was no break: free work does not end by itself.
        $this->travel(40)->minutes();
        $this->assertSame(Phase::Work, $focus->current($this->user)->phase);
    }

    public function test_a_break_turns_into_free_work_on_the_same_task(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-09 20:00', 'Europe/Zurich'));
        $a = $this->task('Bericht', ['size' => Size::Block]);
        $focus = app(FocusSession::class);
        $focus->start($this->user, $a->id);
        $this->travel(26)->minutes(); // the pomodoro ran out: a break

        $this->assertNotSame(Phase::Work, $focus->current($this->user)->phase);
        $focus->toFree($this->user);
        $state = $focus->current($this->user);
        $this->assertSame([Phase::Work, SessionState::FREE, $a->id], [$state->phase, $state->mode, $state->taskId]);
    }

    public function test_free_sessions_offer_15_and_20_minutes(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-09 08:00', 'Europe/Zurich')); // outside every block
        $this->user->forceFill(['focus_pomodoro' => false])->save();
        $a = $this->task('Bericht', ['size' => Size::Long]);
        app(FocusSession::class)->start($this->user, $a->id);

        Livewire::actingAs($this->user)->test(Board::class)
            ->assertSeeHtml('wire:click="setLength(15)"')
            ->assertSeeHtml('wire:click="setLength(20)"')
            ->call('setLength', 15);

        $this->assertSame(15, app(FocusSession::class)->current($this->user)->targetMinutes);
    }
}
