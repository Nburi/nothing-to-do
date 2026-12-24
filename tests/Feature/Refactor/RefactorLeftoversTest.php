<?php

namespace Tests\Feature\Refactor;

use App\Livewire\Shell\Board;
use App\Models\EventCategory;
use App\Models\Task;
use App\Models\User;
use App\Planning\ResetStage;
use App\Planning\Size;
use App\Services\Planning\EveningReset;
use App\Services\Planning\WeekPlanEditor;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * The refactor leftovers from TODO.md that were built on `feature/focus-and-family` (part 3):
 * O17 and the open points of the 4.5 review (docs/steps/4.5-review.md).
 *
 * Week plan Mon–Fri: Deep work (pomodoro) 19:30–21:30, Zurich. Monday 9 November 2026, 20:00.
 */
class RefactorLeftoversTest extends TestCase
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

    private function task(string $title, string $list = 'todos', array $attrs = []): Task
    {
        return Task::forceCreate(array_merge(['user_id' => $this->user->id, 'title' => $title, 'list' => $list, 'size' => Size::Quick], $attrs));
    }

    /**
     * O17: from 720 px to 1280 px the Werkbank bar fits the window. The name never wraps, "Erfassen" is its
     * icon below 1024 px and lies over the bar when open, "Abschalten" and the word "Akku" step back below
     * 1280 px (the word "Akku" also on the phone, whose head has the app switcher too), and the To-do
     * session's start button wraps inside a narrow column.
     */
    public function test_o17_the_top_bar_and_the_start_button_fit_a_narrow_desktop(): void
    {
        $this->task('Brot kaufen');

        Livewire::actingAs($this->user)->test(Board::class)
            ->assertSeeHtml('class="shrink-0 whitespace-nowrap font-display')
            ->assertSeeHtml('class="relative h-9 w-9 shrink-0 lg:w-64 xl:w-72" x-data="captureLine(\'inline\')"')
            ->assertSeeHtml('<span class="sr-only lg:not-sr-only">Erfassen</span>')
            ->assertSeeHtml('class="absolute top-0 right-0 z-10"')
            ->assertSeeHtml('<span class="hidden xl:inline">Feierabend</span>')
            ->assertSeeHtml('<span class="max-xl:sr-only">Akku: </span>Okay')
            ->assertSeeText('Akku: Okay')
            ->assertSeeHtml('data-todo-session')
            ->assertSeeHtml('<span class="text-balance">');
    }

    /**
     * 4.5 #11: on a 390 px phone the list sheet's five tabs fit; the „Wichtig" tab is its flag and count
     * below 384 px of row (the word stays for screen readers) instead of being cut to „Wicht…". The phone
     * head keeps the name on one line.
     */
    public function test_4_5_11_the_list_tabs_and_the_phone_head_fit_a_phone(): void
    {
        $this->task('Zahnarzt anrufen', attrs: ['is_important' => true]);

        Livewire::actingAs($this->user)->test(Board::class)
            ->assertSeeHtml('<div class="@container flex gap-0.5 overflow-x-auto border-b border-line px-2 pb-2" role="tablist">')
            ->assertSeeHtml('<span class="sr-only @sm:not-sr-only">Wichtig</span> <span class="font-mono text-xs font-normal">1</span>')
            // Round 2: the name keeps one line and, with its own padding, a 44-px tap target (truncate clips ::after).
            ->assertSeeHtml('class="-my-[11px] min-w-0 truncate whitespace-nowrap py-[11px] font-display text-[15px] text-ink"');
    }

    /**
     * 4.5 #7: a list with more than 40 loose tasks shows the first 40 and „Alle zeigen (+ N)"; the toggle shows
     * the rest in place and folds back with „Weniger zeigen". An unknown list changes nothing.
     */
    public function test_4_5_7_alle_zeigen_reaches_every_task_of_a_long_list(): void
    {
        foreach (range(1, 43) as $i) {
            $this->task(sprintf('Aufgabe %02d', $i), 'tasks', ['size' => Size::Short, 'board_position' => $i]);
        }

        $board = Livewire::actingAs($this->user)->test(Board::class)
            ->assertSee('Aufgabe 40')
            ->assertDontSee('Aufgabe 41')
            ->assertSee('Alle zeigen (+ 3)')
            ->assertSeeHtml('data-show-all="tasks"');

        $board->call('toggleShowAll', 'tasks')
            ->assertSet('showAll', ['tasks'])
            ->assertSee('Aufgabe 43')
            ->assertSee('Weniger zeigen')
            ->assertDontSee('Alle zeigen (+ 3)');

        $board->call('toggleShowAll', 'nope')->assertSet('showAll', ['tasks']);

        $board->call('toggleShowAll', 'tasks')
            ->assertSet('showAll', [])
            ->assertDontSee('Aufgabe 41')
            ->assertSee('Alle zeigen (+ 3)');
    }

    /**
     * 4.5 round 4 (C192): on the desktop board every startable row shows its Start in the row, not only on
     * hover; in a session the rows' (disabled) Start stays a hover icon.
     */
    public function test_c192_the_row_start_is_visible_on_the_desktop_board(): void
    {
        $this->task('Brot kaufen');
        $this->task('Bericht schreiben', 'tasks', ['size' => Size::Short]);
        $this->task('Idee', 'later');

        $html = Livewire::actingAs($this->user)->test(Board::class)->html();
        $visible = substr_count($html, 'wb:static wb:opacity-100 wb:shadow-none');

        // Each startable row is drawn for the Werkbank column and the Stapel sheet; Later has no Start.
        $this->assertSame(4, $visible);

        $session = Livewire::actingAs($this->user)->test(Board::class)
            ->call('start', Task::where('title', 'Bericht schreiben')->value('id'))->html();
        preg_match_all('/<li\s+wire:key="(?:werkbank|stapel)-session-[^"]*item-\d+".*?<\/li>/s', $session, $rows);
        $this->assertNotEmpty($rows[0], 'the session panels list rows');
        foreach ($rows[0] as $row) {
            $this->assertStringNotContainsString('wb:static', $row, 'a session row keeps its Start as a hover icon');
        }
    }

    /**
     * 4.5 #14: a brand-new account with no task and no block sees its board first: the evening reset (and the
     * battery question at its end) is not offered on its first evening. The nudge link still asks for it, and
     * from the second evening it is offered as usual.
     */
    public function test_4_5_14_an_empty_account_is_not_offered_the_reset_on_its_first_evening(): void
    {
        $reset = app(EveningReset::class);
        $this->travelTo(CarbonImmutable::parse('2026-11-09 19:00', 'Europe/Zurich'));
        $fresh = User::factory()->create(['timezone_offset' => 1, 'timezone_auto_dst' => true]);
        $this->travelTo(CarbonImmutable::parse('2026-11-09 21:00', 'Europe/Zurich'));

        $this->assertSame(ResetStage::Hidden, $reset->stage($fresh));
        $this->assertSame(ResetStage::Offer, $reset->stage($fresh, requested: true), 'the nudge link still asks');
        Livewire::actingAs($fresh)->test(Board::class)->assertSeeHtml('data-reset="hidden"');

        $this->travelTo(CarbonImmutable::parse('2026-11-10 21:00', 'Europe/Zurich'));
        $this->assertSame(ResetStage::Offer, $reset->stage($fresh), 'from the second evening as usual');
    }

    /** 4.5 #14: an account made today that already has a task or a block gets the reset as before. */
    public function test_4_5_14_a_new_account_with_a_task_or_a_block_gets_the_reset(): void
    {
        $reset = app(EveningReset::class);
        $this->travelTo(CarbonImmutable::parse('2026-11-09 19:00', 'Europe/Zurich'));
        $withTask = User::factory()->create(['timezone_offset' => 1, 'timezone_auto_dst' => true]);
        Task::forceCreate(['user_id' => $withTask->id, 'title' => 'Erste Aufgabe', 'list' => 'inbox']);
        $withBlock = User::factory()->create(['timezone_offset' => 1, 'timezone_auto_dst' => true]);
        (new WeekPlanEditor)->addRepeating($withBlock, [1], '19:30', '21:30', EventCategory::factory()->for($withBlock)->pomodoro()->create()->id);
        $this->travelTo(CarbonImmutable::parse('2026-11-09 21:00', 'Europe/Zurich'));

        $this->assertSame(ResetStage::Offer, $reset->stage($withTask));
        $this->assertSame(ResetStage::Offer, $reset->stage($withBlock));
        $this->assertSame(ResetStage::Offer, $reset->stage($this->user), 'an older account is not touched');
    }

    /** 4.5 #7: the list of what is shown is server-written; the browser cannot set it. */
    public function test_4_5_7_show_all_cannot_be_set_from_the_browser(): void
    {
        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::actingAs($this->user)->test(Board::class)->set('showAll', ['tasks']);
    }
}
