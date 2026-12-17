<?php

namespace Tests\Feature\Refactor;

use App\Livewire\Shell\Board;
use App\Livewire\Shell\FocusSettings;
use App\Livewire\Shell\WeekFirstRun;
use App\Models\Area;
use App\Models\EventCategory;
use App\Models\EventTemplate;
use App\Models\Task;
use App\Models\User;
use App\Shell\Tours;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Decisions 5 and 7 (Niels, 2026-12-17): „Nur Liste“ until the first block, the week plan's first run for an empty
 * account, and guided tours on the real interface, started from the settings.
 */
class FirstRunAndToursTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('de');
        $this->travelTo(CarbonImmutable::parse('2026-11-09 08:00', 'Europe/Zurich'));
        $this->user = User::factory()->create(['timezone_offset' => 1, 'timezone_auto_dst' => true]);
        Task::factory()->for($this->user)->create(['title' => 'Steuern', 'list' => 'tasks']);
    }

    // ---- 5: „Nur Liste“ -----------------------------------------------------------------------

    public function test_without_a_block_the_board_is_a_plain_list(): void
    {
        $this->assertTrue($this->user->listOnly());

        $this->actingAs($this->user)->get('/board')->assertOk()
            ->assertSee('data-list-only', false)
            ->assertSee('Nimm dir etwas aus deinen Listen.')
            ->assertDontSee('data-guide="battery"', false)
            ->assertDontSee('data-guide="reset"', false)
            ->assertDontSee('Gerade keine Fokuszeit');
    }

    public function test_the_first_block_or_the_setting_brings_the_time_tools_back(): void
    {
        Livewire::actingAs($this->user)->test(FocusSettings::class)->call('setTimeTools', true);
        $this->assertFalse($this->user->fresh()->listOnly());
        $this->actingAs($this->user->fresh())->get('/board')->assertSee('data-guide="battery"', false)->assertDontSee('data-list-only', false);

        $this->user->forceFill(['show_time_tools' => false])->save();
        $category = EventCategory::factory()->for($this->user)->pomodoro()->create(['name' => 'Arbeit']);
        EventTemplate::factory()->for($this->user)->create(['category_id' => $category->id, 'is_recurring' => true, 'recurrence' => '1,2,3,4,5', 'default_start' => '18:00', 'duration' => 90]);
        $this->assertFalse($this->user->fresh()->listOnly());
        $this->actingAs($this->user->fresh())->get('/board')->assertSee('data-guide="battery"', false);
    }

    // ---- 7: the week plan's first run ---------------------------------------------------------

    public function test_an_empty_account_gets_the_first_run_and_it_makes_categories_and_blocks(): void
    {
        $schule = Area::factory()->for($this->user)->create(['name' => 'Schule']);

        $this->actingAs($this->user)->get('/board/week/plan')->assertOk()->assertSee('data-week-first-run', false)->assertSee('Wofür planst du Zeit?');

        $run = Livewire::actingAs($this->user)->test(WeekFirstRun::class)
            ->call('next')->assertHasErrors('rows.0.name')
            ->set('rows.0.name', 'Lernen')
            ->call('addRow')
            ->set('rows.1.name', 'lernen')
            ->call('next')->assertHasErrors('rows.1.name')
            ->set('rows.1.name', 'Training')
            ->call('next')->assertSet('step', 2)
            ->call('toggleDay', 1, 2)
            ->set('rows.1.end', '17:00')
            ->call('create')->assertHasErrors('rows.1.end')
            ->set('rows.1.end', '19:00')
            ->call('create')->assertSet('step', 3)->assertDispatched('week-plan-created');

        $lernen = EventCategory::where('name', 'Lernen')->sole();
        $training = EventCategory::where('name', 'Training')->sole();
        $this->assertTrue((bool) $lernen->pomodoro_enabled);
        $this->assertFalse((bool) $training->pomodoro_enabled);
        $this->assertSame([$schule->id], $lernen->areas->pluck('id')->all(), 'a focus category takes every area at first');
        $this->assertSame(2, EventTemplate::where('user_id', $this->user->id)->count());
        $template = EventTemplate::where('category_id', $lernen->id)->sole();
        $this->assertSame(['18:00', 90], [substr($template->default_start, 0, 5), (int) $template->duration]);
        $this->assertFalse(WeekFirstRun::wanted($this->user));

        $run->call('undo')->assertSet('step', 2);
        $this->assertSame(0, EventCategory::where('user_id', $this->user->id)->count());
        $this->assertSame(0, EventTemplate::where('user_id', $this->user->id)->count());
    }

    public function test_after_skipping_the_first_run_can_come_back(): void
    {
        // R1: after „Überspringen“ there was no way back to the help.
        Livewire::actingAs($this->user)->test(\App\Livewire\Shell\Week::class, ['view' => 'plan'])
            ->assertSet('firstRun', true)
            ->call('firstRunDone')->assertSet('firstRun', false)
            ->assertSee('data-first-run-again', false)->assertSee('Mit Hilfe einrichten')
            ->call('startFirstRun')->assertSet('firstRun', true)->assertSet('firstRunKey', 1)
            ->assertSee('data-week-first-run', false);
    }

    public function test_the_first_run_can_be_skipped_and_is_not_there_once_something_exists(): void
    {
        Livewire::actingAs($this->user)->test(WeekFirstRun::class)->call('skip')->assertSet('skipped', true)->assertDontSee('data-week-first-run', false);

        EventCategory::factory()->for($this->user)->create(['name' => 'Arbeit']);
        $this->actingAs($this->user)->get('/board/week/plan')->assertOk()->assertDontSee('data-week-first-run', false);
    }

    // ---- 7: guided tours ----------------------------------------------------------------------

    public function test_every_tour_has_texts_in_both_languages(): void
    {
        foreach (['de', 'en'] as $locale) {
            app()->setLocale($locale);
            foreach (Tours::config()['tours'] as $id => $tour) {
                $this->assertStringNotContainsString('onboarding.', $tour['title'], "{$locale} {$id}");
                foreach ($tour['steps'] as $n => $step) {
                    $this->assertStringNotContainsString('onboarding.', $step['title'].$step['body'], "{$locale} {$id} step {$n}");
                }
            }
        }
    }

    public function test_every_tour_target_is_on_its_page(): void
    {
        // A person with a block, a project and a deadline, so every page shows what the tours point at.
        $category = EventCategory::factory()->for($this->user)->pomodoro()->create(['name' => 'Arbeit']);
        EventTemplate::factory()->for($this->user)->create(['category_id' => $category->id, 'is_recurring' => true, 'recurrence' => '1,2,3,4,5', 'default_start' => '18:00', 'duration' => 90]);
        Task::factory()->for($this->user)->create(['title' => 'Abgabe', 'list' => 'tasks', 'hard_deadline' => '2026-11-11']);

        foreach (Tours::STEPS as $id => $steps) {
            foreach ($steps as $n => $step) {
                if ($step['target'] === null) {
                    continue;
                }
                $html = $this->actingAs($this->user)->get(route($step['route'], $step['params'] ?? []))->assertOk()->getContent();
                $this->assertTrue($this->has($html, $step['target']), "tour {$id} step {$n}: {$step['target']} is not on ".$step['route']);
            }
        }
    }

    public function test_the_settings_start_every_tour_and_the_layout_ships_them(): void
    {
        $page = $this->actingAs($this->user)->get('/board/settings')->assertOk()->assertSee('id="tour-config"', false);
        foreach (Tours::ids() as $id) {
            $page->assertSee('rundgang='.$id, false);
        }
        $page->assertSee('Rundgänge');
    }

    /** A tiny selector check: [data-x], [data-x="y"] and #id, as the tours use them. */
    private function has(string $html, string $selector): bool
    {
        if (preg_match('/^#([\w-]+)$/', $selector, $m)) {
            return str_contains($html, 'id="'.$m[1].'"');
        }
        if (preg_match('/^\[([\w-]+)(?:="([^"]*)")?\]$/', $selector, $m)) {
            return isset($m[2]) ? str_contains($html, $m[1].'="'.$m[2].'"') : preg_match('/\s'.preg_quote($m[1], '/').'[\s>=]/', $html) === 1;
        }

        return false;
    }
}
