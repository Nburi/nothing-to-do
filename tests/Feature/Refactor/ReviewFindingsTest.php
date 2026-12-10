<?php

namespace Tests\Feature\Refactor;

use App\Livewire\Shell\Board;
use App\Models\EventCategory;
use App\Models\Task;
use App\Models\User;
use App\Planning\Battery;
use App\Planning\Session\Phase;
use App\Planning\Size;
use App\Services\FocusSession;
use App\Services\Planning\EveningReset;
use App\Services\Planning\FreeTimeIdeas;
use App\Services\Planning\IdeaStatus;
use App\Services\Planning\Suggestions;
use App\Services\Planning\WeekPlanEditor;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Regression tests for the open findings of the reviews 3.6 and 4.5 that were fixed on
 * `feature/review-findings` (docs/steps/3.6-review.md O-list, docs/steps/4.5-review.md open list).
 *
 * Week plan Mon–Fri: Training (fixed) 18:00–19:00, Deep work (pomodoro) 19:30–21:30, Zurich.
 * Monday 9 November 2026.
 */
class ReviewFindingsTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('de');
        $this->user = User::factory()->create(['timezone_offset' => 1, 'timezone_auto_dst' => true]);

        $training = EventCategory::factory()->for($this->user)->create(['name' => 'Training']);
        $deep = EventCategory::factory()->for($this->user)->pomodoro()->create(['name' => 'Deep work']);
        (new WeekPlanEditor)->addRepeating($this->user, [1, 2, 3, 4, 5], '18:00', '19:00', $training->id);
        (new WeekPlanEditor)->addRepeating($this->user, [1, 2, 3, 4, 5], '19:30', '21:30', $deep->id);
    }

    private function at(string $local): CarbonImmutable
    {
        $now = CarbonImmutable::parse($local, 'Europe/Zurich');
        $this->travelTo($now);

        return $now;
    }

    private function task(string $title, string $list = 'tasks', ?Size $size = null, array $extra = []): Task
    {
        static $order = 0;

        return Task::forceCreate(array_merge(['user_id' => $this->user->id, 'title' => $title, 'list' => $list, 'size' => $size, 'sort_order' => $order++], $extra));
    }

    private function board(): \Livewire\Features\SupportTesting\Testable
    {
        app(EveningReset::class)->close($this->user);
        app(EveningReset::class)->answerBattery($this->user, null);

        return Livewire::actingAs($this->user)->test(Board::class);
    }

    // O4: the label and the timer say the same.

    public function test_o4_the_start_button_names_the_timer_not_the_size_estimate(): void
    {
        $this->at('2026-11-09 19:45');
        $this->task('Grosses Ding', 'tasks', Size::Block);

        $this->board()->assertSee('Start · 25 min')->assertDontSee('Start · 100 min');
    }

    // O5: the empty Ideen page says where the text goes.

    public function test_o5_the_empty_ideas_button_names_the_inbox(): void
    {
        $this->actingAs($this->user)->get(route('shell.ideas'))->assertOk()->assertSee('Idee in die Inbox legen');
    }

    // O6: "Doch eine Idee zeigen" only when taking it back shows an idea.

    public function test_o6_undo_mine_is_not_offered_when_it_would_show_nothing(): void
    {
        $this->at('2026-11-09 12:00');
        $idea = $this->task('Einzige Idee', 'later', Size::Short);
        $ideas = app(FreeTimeIdeas::class);

        $this->assertSame($idea->id, $ideas->current($this->user)->task->id);
        $ideas->another($this->user); // the only idea is taken: nothing new left today
        $offer = $ideas->keepMine($this->user);

        $this->assertSame(IdeaStatus::Mine, $offer->status);
        $this->assertFalse($offer->revealable);
        $this->board()->assertSee('Der Rest gehört dir.')->assertDontSee('Doch eine Idee zeigen');
    }

    public function test_o6_undo_mine_is_offered_while_the_slots_idea_is_still_there(): void
    {
        $this->at('2026-11-09 12:00');
        $this->task('Eine Idee', 'later', Size::Short);
        $ideas = app(FreeTimeIdeas::class);

        $ideas->current($this->user);
        $offer = $ideas->keepMine($this->user);

        $this->assertTrue($offer->revealable);
        $this->board()->assertSee('Doch eine Idee zeigen');
    }

    // O15: at battery "Leer" a big task does not start by itself.

    private function lateBigTask(): Task
    {
        // Four sessions due today with about one block left: late, so the engine never shrinks it.
        return $this->task('Abgabe', 'tasks', Size::Block, ['hard_deadline' => '2026-11-09']);
    }

    public function test_o15_a_big_late_task_does_not_follow_done_at_battery_low(): void
    {
        $now = $this->at('2026-11-09 19:45');
        $small = $this->task('Kleines', 'tasks', Size::Quick);
        $big = $this->lateBigTask();
        app(Suggestions::class)->setBattery($this->user, Battery::Low, $now);

        $this->assertNull(app(Suggestions::class)->nextInSession($this->user, $small->id, $now));
    }

    public function test_o15_the_same_task_follows_done_at_battery_okay(): void
    {
        $now = $this->at('2026-11-09 19:45');
        $small = $this->task('Kleines', 'tasks', Size::Quick);
        $big = $this->lateBigTask();
        app(Suggestions::class)->setBattery($this->user, Battery::Okay, $now);

        $this->assertSame($big->id, app(Suggestions::class)->nextInSession($this->user, $small->id, $now));
    }

    public function test_o15_done_at_battery_low_ends_the_session_and_says_why(): void
    {
        $now = $this->at('2026-11-09 19:45');
        $small = $this->task('Kleines', 'tasks', Size::Quick);
        $this->lateBigTask();
        app(Suggestions::class)->setBattery($this->user, Battery::Low, $now);
        app(FocusSession::class)->start($this->user, $small->id, $now);

        $this->board()->call('done')
            ->assertSee('Dein Akku ist leer, darum startet das Nächste nicht von selbst.');
        $this->assertSame(Phase::Idle, app(FocusSession::class)->current($this->user, $now)->phase);
    }

    // 4.5 #4: overlapping blocks of one category do not count a session twice.

    public function test_overlapping_blocks_of_one_category_add_up_to_the_day_chip(): void
    {
        $this->at('2026-11-09 12:00');
        $focus = EventCategory::factory()->for($this->user)->pomodoro()->create(['name' => 'Focus']);
        // Saturday has no other block: 10:00–12:00 and 11:00–13:00 overlap for one hour.
        (new WeekPlanEditor)->addRepeating($this->user, [6], '10:00', '12:00', $focus->id);
        (new WeekPlanEditor)->addRepeating($this->user, [6], '11:00', '13:00', $focus->id);

        $saturday = collect(Livewire::actingAs($this->user)->test(\App\Livewire\Shell\Week::class)->instance()->columns)
            ->firstWhere('date', '2026-11-14');

        $this->assertGreaterThan(0, $saturday['sessions']);
        $this->assertSame($saturday['sessions'], array_sum(array_column($saturday['blocks'], 'sessions')));
    }

    // O11: Fertig is undoable.

    public function test_o11_done_leaves_a_notice_with_undo_that_brings_the_task_back(): void
    {
        $now = $this->at('2026-11-09 19:45');
        $task = $this->task('Laborbericht', 'tasks', Size::Short);
        app(FocusSession::class)->start($this->user, $task->id, $now);

        $board = $this->board()->call('done')
            ->assertSee('Erledigt: Laborbericht.')
            ->assertSeeHtml('data-done-undo');
        $this->assertTrue($task->fresh()->is_completed);

        $board->call('undoDone')->assertSee('Zurückgeholt: Laborbericht.')->assertDontSeeHtml('data-done-undo');
        $this->assertFalse($task->fresh()->is_completed);
    }

    public function test_o11_the_undo_button_goes_with_its_notice(): void
    {
        $now = $this->at('2026-11-09 19:45');
        $task = $this->task('Laborbericht', 'tasks', Size::Short);
        $other = $this->task('Anderes', 'tasks', Size::Short);
        app(FocusSession::class)->start($this->user, $task->id, $now);

        $this->board()->call('done')->assertSeeHtml('data-done-undo')
            ->call('start', $other->id)->call('shrink', $other->id)
            ->assertDontSeeHtml('data-done-undo');
    }

    // O20: the hidden page title follows the pause.

    public function test_o20_the_page_title_says_paused_while_the_session_is_paused(): void
    {
        $now = $this->at('2026-11-09 19:45');
        $task = $this->task('Laborbericht', 'tasks', Size::Short);
        app(FocusSession::class)->start($this->user, $task->id, $now);

        $this->board()->assertSee('Session läuft: Laborbericht')
            ->call('pause')->assertSee('Session pausiert: Laborbericht')->assertDontSee('Session läuft: Laborbericht');
    }

    // O8: the disabled starts say why in plain sight; the board opens on the running task's list.

    public function test_o8_the_peek_panel_says_why_start_is_disabled_and_opens_on_the_running_list(): void
    {
        $now = $this->at('2026-11-09 19:45');
        $task = $this->task('Laborbericht', 'tasks', Size::Short);
        app(FocusSession::class)->start($this->user, $task->id, $now);

        $html = $this->board()->html();
        $this->assertStringContainsString('data-locked-hint', $html);
        $this->assertStringContainsString("peek ? null : 'tasks'", html_entity_decode($html, ENT_QUOTES));
    }

    // O10: the reset's examples are a sentence, not chips that look like buttons.

    public function test_o10_the_reset_examples_are_plain_text(): void
    {
        $this->at('2026-11-09 20:00');

        $html = Livewire::actingAs($this->user)->test(Board::class)->call('beginReset')->html();
        $this->assertStringContainsString('Zum Beispiel: Duschen · Etwas essen · Kurz raus', preg_replace('/\s+/', ' ', strip_tags($html)));
        $this->assertStringNotContainsString('bg-accent-soft px-3.5 py-1.5', $html);
    }

    // O7: the Stapel pile says "Heute", not "Heute Abend", and a free afternoon is not "tonight".

    public function test_o7_a_kept_afternoon_slot_says_today_not_tonight(): void
    {
        // Sunday: one early block, so the free slot after it runs to midnight but starts in the afternoon.
        $early = EventCategory::factory()->for($this->user)->pomodoro()->create(['name' => 'Early']);
        (new WeekPlanEditor)->addRepeating($this->user, [7], '14:00', '15:30', $early->id);
        $this->at('2026-11-15 16:00');
        $this->task('Idee', 'later', Size::Short);
        app(FreeTimeIdeas::class)->keepMine($this->user);

        $this->board()->assertSee('Heute kommt keine Idee mehr.')->assertDontSee('Heute Abend kommt keine Idee mehr.');
    }

    // O12: a time that has passed today is not "Heute ab".

    public function test_o12_saving_a_passed_time_says_it_counts_from_the_next_day(): void
    {
        $this->at('2026-11-09 19:00');

        Livewire::actingAs($this->user)->test(\App\Livewire\Shell\NudgeTimes::class)
            ->call('addTime', 1)->set('times.1', '18:00')->call('save')
            ->assertSee('Gespeichert. Heute ist 18:00 schon vorbei, es gilt ab dem nächsten Tag.')
            ->assertDontSee('Heute ab 18:00');
    }

    // 4.5 #6: the column count says what it holds.

    public function test_the_tasks_count_explains_the_marked_tasks_up_in_the_band(): void
    {
        $this->at('2026-11-09 12:00');
        $this->task('Eins', 'tasks', Size::Short);
        $this->task('Zwei', 'tasks', Size::Short, ['is_important' => true]);

        $board = $this->board();
        $this->assertSame(2, $board->instance()->counts['tasks']);
        $board->assertSee('2 offen in dieser Liste, davon 1 oben bei „Wichtig“', false);
    }

    // 4.5 #7: "+ N weitere" in the Inbox opens the sort.

    public function test_the_inbox_overflow_line_opens_the_sort(): void
    {
        $this->at('2026-11-09 12:00');
        for ($i = 0; $i < \App\Livewire\Shell\Board::LIST_LIMIT + 5; $i++) {
            $this->task("Eintrag $i", 'inbox');
        }

        $html = html_entity_decode($this->board()->html(), ENT_QUOTES);
        $this->assertMatchesRegularExpression('/open-sort[^>]*>\s*\+ 5 weitere/', $html);
    }

    // 4.5 #8: a 500 character title is clipped on the board card and the suggestion.

    public function test_a_very_long_title_is_clipped_on_the_board(): void
    {
        $this->at('2026-11-09 19:45');
        $this->task(str_repeat('Wort ', 100), 'tasks', Size::Short);

        $html = $this->board()->html();
        $this->assertStringContainsString('line-clamp-4', $html);
        $this->assertStringContainsString('line-clamp-3', $html);
    }

    // 4.5 #5: the week-plan copy does not promise "ab morgen".

    public function test_the_week_plan_copy_does_not_promise_tomorrow(): void
    {
        $this->at('2026-11-09 12:00');

        Livewire::actingAs($this->user)->test(\App\Livewire\Shell\Week::class, ['view' => 'plan'])
            ->assertSee('Änderungen gelten ab jetzt.')->assertDontSee('ab morgen');
    }

    // 4.5 #3: areas can be renamed and deleted (with undo that puts everything back).

    private function areaWithTaskAndLink(): array
    {
        $area = \App\Models\Area::factory()->for($this->user)->create(['name' => 'Schule']);
        $task = $this->task('Mathe', 'tasks', Size::Short, ['area_id' => $area->id]);
        $category = EventCategory::forUser($this->user)->where('name', 'Deep work')->first();
        $category->syncAreas([$area->id]);

        return [$area, $task, $category];
    }

    public function test_an_area_can_be_renamed_on_the_settings_page(): void
    {
        [$area] = $this->areaWithTaskAndLink();

        $page = Livewire::actingAs($this->user)->test(\App\Livewire\Shell\Categories::class)
            ->assertSeeHtml('data-area="'.$area->id.'"')
            ->call('renameArea', $area->id, '  Studium ')->assertHasNoErrors();

        $this->assertSame('Studium', $area->fresh()->name);
        $page->call('renameArea', $area->id, '')->assertHasErrors(['renameArea.'.$area->id])->assertSee('Gib dem Bereich einen Namen.');
        $this->assertSame('Studium', $area->fresh()->name);
    }

    public function test_an_area_cannot_take_the_name_of_another_one(): void
    {
        [$area] = $this->areaWithTaskAndLink();
        \App\Models\Area::factory()->for($this->user)->create(['name' => 'Sport']);

        Livewire::actingAs($this->user)->test(\App\Livewire\Shell\Categories::class)
            ->call('renameArea', $area->id, 'sport')->assertSee('Diesen Bereich gibt es schon.');
        $this->assertSame('Schule', $area->fresh()->name);
    }

    public function test_deleting_an_area_keeps_its_tasks_and_undo_puts_area_and_links_back(): void
    {
        [$area, $task, $category] = $this->areaWithTaskAndLink();

        $page = Livewire::actingAs($this->user)->test(\App\Livewire\Shell\Categories::class)
            ->call('deleteArea', $area->id)
            ->assertSee('Bereich „Schule“ gelöscht, 1 Aufgabe ist jetzt ohne Bereich.')->assertDontSee('|[2,*]', false);

        $this->assertNull(\App\Models\Area::find($area->id));
        $this->assertNull($task->fresh()->area_id, 'the task stays, without its area');
        $this->assertSame('tasks', $task->fresh()->list);
        $this->assertSame([], $category->fresh()->areas->all());

        $page->call('undo')->assertSee('Bereich „Schule“ ist wieder da.');
        $restored = \App\Models\Area::forUser($this->user)->where('name', 'Schule')->first();
        $this->assertNotNull($restored);
        $this->assertSame($restored->id, $task->fresh()->area_id);
        $this->assertSame([$restored->id], $category->fresh()->areas->pluck('id')->all());
    }

    public function test_area_actions_never_touch_another_users_area(): void
    {
        $other = User::factory()->create();
        $foreign = \App\Models\Area::factory()->for($other)->create(['name' => 'Fremd']);

        Livewire::actingAs($this->user)->test(\App\Livewire\Shell\Categories::class)
            ->call('renameArea', $foreign->id, 'Meins')->call('deleteArea', $foreign->id);

        $this->assertSame('Fremd', $foreign->fresh()->name);
    }

    public function test_o7_no_keep_mine_in_the_night_before_the_days_free_time_starts(): void
    {
        $this->at('2026-11-10 02:35');
        $this->task('Idee', 'later', Size::Short);

        $offer = app(FreeTimeIdeas::class)->current($this->user);
        $this->assertNotNull($offer->slot);
        $this->assertFalse($offer->slotIsNow);
        $this->assertFalse($offer->canKeepMine());

        $this->at('2026-11-10 12:00');
        $this->assertTrue(app(FreeTimeIdeas::class)->current($this->user)->canKeepMine());
    }

    /** O2 / 4.5 #23: JS has no unit tests; the behaviour was verified live (TESTBERICHT B140), this pins the source. */
    public function test_a_server_error_re_renders_the_component_once_but_never_a_failed_refresh(): void
    {
        $js = file_get_contents(resource_path('js/app.js'));

        $this->assertStringContainsString("action.name === '\$refresh'", $js);
        $this->assertStringContainsString('component.$wire?.$refresh()', $js);
    }

    // Round 4: a long task under a one hour block is shown with the minutes that fit, not its whole size.

    public function test_the_block_plan_shows_only_the_minutes_that_fit_into_the_block(): void
    {
        $now = $this->at('2026-11-09 19:35');
        $this->task('Grosse Arbeit', 'tasks', Size::Block);

        $plan = app(Suggestions::class)->todoSession($this->user, $now)->block;

        $this->assertNotNull($plan);
        $this->assertLessThanOrEqual(2 * 25 * 2, $plan->minutes(), 'the block (19:30–21:30) has four slots, 100 minutes');
        $this->assertSame(100, $plan->minutes());
    }

    // 4.5 #9: a one hour block is one line (time, title, sessions) and no longer overprints itself.

    public function test_a_one_hour_block_is_one_line_in_the_zeitplan(): void
    {
        $this->at('2026-11-09 12:00');
        $focus = EventCategory::factory()->for($this->user)->pomodoro()->create(['name' => 'Kurz']);
        (new WeekPlanEditor)->addRepeating($this->user, [3], '10:00', '11:00', $focus->id);

        $html = Livewire::actingAs($this->user)->test(\App\Livewire\Shell\Week::class)->html();
        $this->assertMatchesRegularExpression('/10:00<\/span><b class="truncate font-semibold">Kurz<\/b>(?:<!--.*?-->)*<span[^>]*>2×<\/span>/', $html);
    }
}
