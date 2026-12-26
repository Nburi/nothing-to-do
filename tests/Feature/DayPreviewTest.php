<?php

namespace Tests\Feature;

use App\Livewire\DayPreview;
use App\Models\AgendaEntry;
use App\Models\CraftIdea;
use App\Models\Project;
use App\Models\ScheduleEvent;
use App\Models\Task;
use App\Models\User;
use App\Services\DayPreviewData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class DayPreviewTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_ticking_a_task_keeps_it_listed_and_can_be_undone(): void
    {
        Carbon::setTestNow('2026-09-17 09:00:00');
        $user = User::factory()->create(['timezone_offset' => 0]);
        $task = Task::factory()->for($user)->today()->create(['today_date' => '2026-09-17', 'deadline' => '2026-09-17']);
        $this->actingAs($user);

        $page = Livewire::test(DayPreview::class)->call('toggleTask', $task->id);

        $this->assertTrue($task->fresh()->is_completed);
        $this->assertSame(0, $page->instance()->today()['count']);
        $this->assertTrue($page->instance()->today()['items'][0]['done']);
        $this->assertTrue($page->instance()->due()['items'][0]['done']);
        $page->assertDontSee('Jetzt vorbereiten')->call('toggleTask', $task->id);
        $this->assertFalse($task->fresh()->is_completed);
    }

    public function test_ticking_homework_keeps_it_listed(): void
    {
        Carbon::setTestNow('2026-09-17 09:00:00');
        $user = User::factory()->create(['timezone_offset' => 0]);
        $entry = AgendaEntry::factory()->for($user)->homework()->create(['date' => '2026-09-17']);
        $this->actingAs($user);

        $page = Livewire::test(DayPreview::class)->call('toggleAgenda', $entry->id);

        $this->assertTrue($entry->fresh()->isDoneFor($user));
        $this->assertSame(0, $page->instance()->agenda()['count']);
        $this->assertTrue($page->instance()->agenda()['items'][0]['done']);
    }

    public function test_flagging_for_today_moves_an_inbox_task_out_of_the_inbox(): void
    {
        Carbon::setTestNow('2026-09-17 09:00:00');
        $user = User::factory()->create(['timezone_offset' => 0]);
        $task = Task::factory()->for($user)->create(['list' => 'inbox', 'due_date' => '2026-09-15']);
        $this->actingAs($user);

        Livewire::test(DayPreview::class)->call('flagToday', $task->id);

        $task->refresh();
        $this->assertTrue($task->is_today);
        $this->assertSame('tasks', $task->list);
        $this->assertSame('2026-09-17', $task->today_date->toDateString());
    }

    public function test_all_overdue_can_be_flagged_at_once_but_project_tasks_stay_out(): void
    {
        Carbon::setTestNow('2026-09-17 09:00:00');
        $user = User::factory()->create(['timezone_offset' => 0]);
        $soft = Task::factory()->for($user)->create(['due_date' => '2026-09-15']);
        $hard = Task::factory()->for($user)->create(['deadline' => '2026-09-15']);
        $soon = Task::factory()->for($user)->create(['due_date' => '2026-09-19']);
        $inProject = Task::factory()->for($user)->create(['project_id' => Project::factory()->for($user)->create()->id, 'list' => 'projects', 'due_date' => '2026-09-15']);
        $this->actingAs($user);

        Livewire::test(DayPreview::class)->call('flagOverdueToday');

        $this->assertTrue($soft->fresh()->is_today);
        $this->assertTrue($hard->fresh()->is_today);
        $this->assertFalse($soon->fresh()->is_today);
        $this->assertFalse($inProject->fresh()->is_today);
    }

    public function test_tomorrow_moves_a_soft_date_but_never_a_deadline(): void
    {
        Carbon::setTestNow('2026-09-17 09:00:00');
        $user = User::factory()->create(['timezone_offset' => 0]);
        $soft = Task::factory()->for($user)->today()->create(['due_date' => '2026-09-15']);
        $hard = Task::factory()->for($user)->create(['deadline' => '2026-09-15']);
        $this->actingAs($user);

        Livewire::test(DayPreview::class)->call('moveToTomorrow', $soft->id)->call('moveToTomorrow', $hard->id);

        $this->assertSame('2026-09-18', $soft->fresh()->due_date->toDateString());
        $this->assertFalse($soft->fresh()->is_today);
        $this->assertSame('2026-09-15', $hard->fresh()->deadline->toDateString());
        $this->assertNull($hard->fresh()->due_date);
    }

    public function test_another_users_task_cannot_be_touched(): void
    {
        $user = User::factory()->create(['timezone_offset' => 0]);
        $foreign = Task::factory()->create();
        $this->actingAs($user);

        foreach (['toggleTask', 'flagToday', 'moveToTomorrow'] as $action) {
            Livewire::test(DayPreview::class)->call($action, $foreign->id)->assertStatus(404);
        }

        $this->assertFalse($foreign->fresh()->is_completed);
        $this->assertFalse($foreign->fresh()->is_today);
    }

    public function test_auto_open_is_off_by_default(): void
    {
        $user = User::factory()->create(['onboarding_completed_at' => now()]);
        $this->assertFalse($user->day_preview_auto_open);

        $this->actingAs($user)->get('/')->assertRedirect(route('app'));
    }

    public function test_auto_open_shows_the_briefing_on_the_first_start_of_the_day_only(): void
    {
        Carbon::setTestNow('2026-09-17 09:00:00');
        $user = User::factory()->create(['timezone_offset' => 0, 'day_preview_auto_open' => true, 'onboarding_completed_at' => now()]);
        $this->actingAs($user);

        $this->get('/')->assertRedirect(route('today'));
        $this->get('/dashboard')->assertRedirect(route('today'));
        $this->get('/app')->assertOk();
        $this->get('/app/today')->assertOk();
        $this->get('/')->assertRedirect(route('app'));

        Carbon::setTestNow('2026-09-18 07:00:00');
        $this->get('/')->assertRedirect(route('today'));
    }

    public function test_auto_open_waits_for_onboarding(): void
    {
        $user = User::factory()->create(['day_preview_auto_open' => true, 'onboarding_completed_at' => null]);

        $this->actingAs($user)->get('/')->assertRedirect(route('app'));
    }

    public function test_the_setting_is_toggled_in_settings(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        Livewire::test(\App\Livewire\Settings::class)->call('toggleDayPreviewAutoOpen')->assertSet('dayPreviewAutoOpen', true);

        $this->assertTrue($user->fresh()->day_preview_auto_open);
    }

    public function test_a_guest_is_redirected_to_login(): void
    {
        $this->get('/app/today')->assertRedirect('/login');
    }

    public function test_the_greeting_pool_is_read_from_the_config_file_not_hardcoded(): void
    {
        Carbon::setTestNow('2026-09-17 19:00:00'); // evening pool
        config(['day_preview.greetings.evening' => ['Config-Begrüssung für :name.']]);
        $user = User::factory()->create(['timezone_offset' => 0, 'name' => 'Config Tester']);
        $this->actingAs($user);

        Livewire::test(DayPreview::class)->assertSee('Config-Begrüssung für Config Tester.');
    }

    public function test_a_streak_milestone_in_config_overrides_the_greeting_pool(): void
    {
        Carbon::setTestNow('2026-09-17 09:00:00');
        // A fresh user's streak is 0 — using it as the milestone key keeps this
        // test independent of fabricating a real multi-day streak.
        config(['day_preview.milestones' => [0 => 'Test-Meilenstein-Zeile']]);
        $user = User::factory()->create(['timezone_offset' => 0]);
        $this->actingAs($user);

        Livewire::test(DayPreview::class)->assertSee('Test-Meilenstein-Zeile');
    }

    public function test_the_page_renders_and_marks_it_seen(): void
    {
        Carbon::setTestNow('2026-09-17 09:00:00');
        $user = User::factory()->create(['timezone_offset' => 0]);
        $this->actingAs($user);

        $this->assertFalse($user->fresh()->hasSeenDayPreviewToday());

        Livewire::test(DayPreview::class)->assertOk();

        $this->assertTrue($user->fresh()->hasSeenDayPreviewToday());
    }

    public function test_the_seen_flag_is_time_of_day_independent(): void
    {
        // 14:00, well past any "morning" window — the plan's own GERATEN line:
        // the dot must still clear on the day's first visit, whatever the hour.
        Carbon::setTestNow('2026-09-17 14:00:00');
        $user = User::factory()->create(['timezone_offset' => 0]);
        $this->actingAs($user);

        Livewire::test(DayPreview::class);

        $this->assertTrue($user->fresh()->hasSeenDayPreviewToday());
    }

    public function test_emergency_mode_replaces_the_grid_with_a_roadmap(): void
    {
        Carbon::setTestNow('2026-09-17 09:00:00');
        $user = User::factory()->create(['timezone_offset' => 0]);
        $project = Project::factory()->for($user)->create();
        Task::factory()->for($user)->create(['project_id' => $project->id, 'is_completed' => true, 'completed_at' => now()]);
        Task::factory()->for($user)->create(['project_id' => $project->id, 'title' => 'Nächster Schritt', 'sort_order' => 0]);
        $user->update(['emergency_project_id' => $project->id]);
        $this->actingAs($user->fresh());

        Livewire::test(DayPreview::class)
            ->assertSee('Notfallmodus aktiv')
            ->assertSee($project->name)
            ->assertSee('Nächster Schritt')
            ->assertDontSee('Tagesziel');
    }

    public function test_shows_a_prepare_nudge_and_a_craft_idea_when_nothing_is_flagged_for_today(): void
    {
        Carbon::setTestNow('2026-09-17 09:00:00');
        $user = User::factory()->create(['timezone_offset' => 0]);
        CraftIdea::factory()->for($user)->create(['title' => 'Vogelhaus bauen']);
        $this->actingAs($user);

        Livewire::test(DayPreview::class)
            ->assertSee('Jetzt vorbereiten')
            ->assertSee('Vogelhaus bauen');
    }

    public function test_hides_the_craft_idea_once_something_is_flagged_for_today(): void
    {
        Carbon::setTestNow('2026-09-17 09:00:00');
        $user = User::factory()->create(['timezone_offset' => 0]);
        Task::factory()->for($user)->today()->create();
        CraftIdea::factory()->for($user)->create(['title' => 'Vogelhaus bauen']);
        $this->actingAs($user);

        Livewire::test(DayPreview::class)
            ->assertDontSee('Jetzt vorbereiten')
            ->assertDontSee('Vogelhaus bauen');
    }

    public function test_due_items_are_bucketed_overdue_today_and_soon_and_all_listed(): void
    {
        Carbon::setTestNow('2026-09-17 09:00:00');
        $user = User::factory()->create(['timezone_offset' => 0]);
        Task::factory()->for($user)->create(['title' => 'Überfällige Aufgabe', 'deadline' => '2026-09-15']);
        Task::factory()->for($user)->create(['title' => 'Heutige Aufgabe', 'deadline' => '2026-09-17']);
        Task::factory()->for($user)->count(4)->sequence(
            ['title' => 'Bald A', 'due_date' => '2026-09-18'],
            ['title' => 'Bald B', 'due_date' => '2026-09-19'],
            ['title' => 'Bald C', 'due_date' => '2026-09-20'],
            ['title' => 'Bald D', 'due_date' => '2026-09-21'],
        )->create();
        $this->actingAs($user);

        $page = Livewire::test(DayPreview::class);

        $due = $page->instance()->due();
        $this->assertSame(6, $due['count']);
        $this->assertSame('overdue', $due['items'][0]['bucket']);
        $this->assertSame('today', $due['items'][1]['bucket']);
        $this->assertSame(1, $due['overdue']);
        $page->assertSee('Bald D')->assertSee('1 überfällig')->assertSee('Alle Überfälligen auf heute');
    }

    public function test_hides_the_schedule_card_when_the_module_is_hidden(): void
    {
        Carbon::setTestNow('2026-09-17 09:00:00');
        $user = User::factory()->create(['timezone_offset' => 0, 'hidden_modules' => ['schedule']]);
        ScheduleEvent::factory()->for($user)->on('2026-09-17')->create(['title' => 'Schule']);
        $this->actingAs($user);

        Livewire::test(DayPreview::class)->assertDontSee('Zeitplan heute');
    }

    public function test_hides_the_agenda_tile_and_drops_homework_from_due_when_the_module_is_hidden(): void
    {
        Carbon::setTestNow('2026-09-17 09:00:00');
        $user = User::factory()->create(['timezone_offset' => 0, 'hidden_modules' => ['agenda']]);
        AgendaEntry::factory()->for($user)->homework()->create(['title' => 'Verstecktes Hausaufgabe', 'date' => '2026-09-17']);
        $this->actingAs($user);

        $page = Livewire::test(DayPreview::class);

        $this->assertNull($page->instance()->agenda());
        $page->assertDontSee('Verstecktes Hausaufgabe');
    }

    public function test_every_tile_is_a_real_link_to_its_source_page(): void
    {
        Carbon::setTestNow('2026-09-17 09:00:00');
        $user = User::factory()->create(['timezone_offset' => 0]);
        Task::factory()->for($user)->create(['deadline' => '2026-09-17']);
        AgendaEntry::factory()->for($user)->homework()->create(['date' => '2026-09-17']);
        $this->actingAs($user);

        Livewire::test(DayPreview::class)
            ->assertSeeHtml(route('app'))
            ->assertSeeHtml(route('agenda'))
            ->assertSeeHtml(route('progress'));
    }

    public function test_shows_todays_schedule_blocks(): void
    {
        Carbon::setTestNow('2026-09-17 09:00:00');
        $user = User::factory()->create(['timezone_offset' => 0]);
        ScheduleEvent::factory()->for($user)->on('2026-09-17')->at('08:00', '12:00')->create(['title' => 'Schule']);
        ScheduleEvent::factory()->for($user)->on('2026-09-18')->create(['title' => 'Morgen erst']);
        $this->actingAs($user);

        Livewire::test(DayPreview::class)
            ->assertSee('Zeitplan heute')
            ->assertSee('Schule')
            ->assertDontSee('Morgen erst');
    }

    public function test_reads_is_today_flat_regardless_of_list(): void
    {
        Carbon::setTestNow('2026-09-17 09:00:00');
        $user = User::factory()->create(['timezone_offset' => 0]);
        // Deliberately violates the normal "no is_today task sits in inbox" shape —
        // proves the read is concept-agnostic (flat over is_today) rather than list-aware.
        Task::factory()->for($user)->create(['list' => 'inbox', 'is_today' => true, 'title' => 'Flach gelesen']);
        $this->actingAs($user);

        Livewire::test(DayPreview::class)->assertSee('Flach gelesen');
    }

    public function test_never_shows_another_users_data(): void
    {
        Carbon::setTestNow('2026-09-17 09:00:00');
        $other = User::factory()->create(['timezone_offset' => 0]);
        Task::factory()->for($other)->today()->create(['title' => 'Fremde Aufgabe']);
        ScheduleEvent::factory()->for($other)->on('2026-09-17')->create(['title' => 'Fremder Termin']);

        $user = User::factory()->create(['timezone_offset' => 0]);
        $this->actingAs($user);

        Livewire::test(DayPreview::class)
            ->assertDontSee('Fremde Aufgabe')
            ->assertDontSee('Fremder Termin');
    }

    public function test_notification_summary_names_tasks_terms_and_due_items(): void
    {
        Carbon::setTestNow('2026-09-17 09:00:00');
        $user = User::factory()->create(['timezone_offset' => 0]);
        Task::factory()->for($user)->today()->count(2)->create();
        Task::factory()->for($user)->create(['deadline' => '2026-09-17']);
        ScheduleEvent::factory()->for($user)->on('2026-09-17')->create();

        $this->assertSame(
            '2 Aufgaben für heute, 1 Termin, 1 Aufgabe fällig.',
            DayPreviewData::notificationSummary($user)
        );
    }

    public function test_notification_summary_uses_singular_for_exactly_one(): void
    {
        Carbon::setTestNow('2026-09-17 09:00:00');
        $user = User::factory()->create(['timezone_offset' => 0]);
        Task::factory()->for($user)->today()->create();

        $this->assertSame('1 Aufgabe für heute.', DayPreviewData::notificationSummary($user));
    }

    public function test_notification_summary_falls_back_to_a_calm_line_when_the_day_is_empty(): void
    {
        Carbon::setTestNow('2026-09-17 09:00:00');
        $user = User::factory()->create(['timezone_offset' => 0]);

        $this->assertSame('Nichts Dringendes — ein ruhiger Tag.', DayPreviewData::notificationSummary($user));
    }
}
