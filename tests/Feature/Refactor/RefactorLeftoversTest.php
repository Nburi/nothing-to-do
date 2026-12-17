<?php

namespace Tests\Feature\Refactor;

use App\Livewire\Shell\Board;
use App\Models\EventCategory;
use App\Models\Task;
use App\Models\User;
use App\Planning\Size;
use App\Services\Planning\WeekPlanEditor;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
            ->assertSeeHtml('<span class="hidden xl:inline">Abschalten</span>')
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
            ->assertSeeHtml('class="min-w-0 truncate whitespace-nowrap font-display text-[15px] text-ink"');
    }
}
