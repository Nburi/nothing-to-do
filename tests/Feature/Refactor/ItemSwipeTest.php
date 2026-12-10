<?php

namespace Tests\Feature\Refactor;

use App\Livewire\Shell\Board;
use App\Livewire\Shell\ItemEditor;
use App\Models\Task;
use App\Models\User;
use App\Services\Planning\EveningReset;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * TEST_NOTES item 4 (mockup approved 2026-12-10): a row of the phone's lists can be swiped.
 * Inbox: right = To-do, left = Task. To-do / Task: right = Starten, left = Bearbeiten.
 * The gesture itself lives in resources/js/item-swipe.js and was checked in a real browser at
 * 375 px; here: which rows offer which actions, and that the actions they send do what they say.
 */
class ItemSwipeTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('de');
        $this->travelTo(CarbonImmutable::parse('2026-11-09 20:00', 'Europe/Zurich'));
        $this->user = User::factory()->create(['timezone_offset' => 1, 'timezone_auto_dst' => true]);
        app(EveningReset::class)->close($this->user);
        app(EveningReset::class)->answerBattery($this->user, null);
    }

    private function task(string $title, string $list): Task
    {
        return Task::forceCreate(['user_id' => $this->user->id, 'title' => $title, 'list' => $list]);
    }

    /** @return list<string> the opening <li> tags of the board's task rows */
    private function rows(string $html, Task $task): array
    {
        preg_match_all('/<li\b[^>]*wire:key="[a-z]+-[a-z]+-(?:[a-z]+-)?item-'.$task->id.'"[^>]*>/s', $html, $m);

        return $m[0];
    }

    public function test_stapel_rows_offer_the_swipe_and_werkbank_rows_do_not(): void
    {
        $inbox = $this->task('Velo-Licht', 'inbox');
        $todo = $this->task('Mathe', 'todos');
        $task = $this->task('Vortrag', 'tasks');
        $later = $this->task('Irgendwann', 'later');

        $html = Livewire::actingAs($this->user)->test(Board::class)->html();

        foreach ([[$inbox, 'todos|tasks'], [$todo, 'start|edit'], [$task, 'start|edit']] as [$row, $swipe]) {
            $tags = $this->rows($html, $row);
            $this->assertNotEmpty($tags, "row {$row->title} is on the board");
            foreach ($tags as $tag) {
                $stapel = str_contains($tag, 'wire:key="stapel-');
                $this->assertSame($stapel, str_contains($tag, 'data-swipe="'.$swipe.'"'), $tag);
            }
            $this->assertTrue(collect($tags)->contains(fn ($t) => str_contains($t, 'wire:key="stapel-')), "{$row->title} has a Stapel row");
        }

        foreach ($this->rows($html, $later) as $tag) {
            $this->assertStringNotContainsString('data-swipe', $tag, 'Later rows have no swipe');
        }
    }

    public function test_the_inbox_list_says_once_that_it_can_be_swiped(): void
    {
        $html = Livewire::actingAs($this->user)->test(Board::class)->html();
        $this->assertStringNotContainsString('data-swipe-hint', $html, 'no hint while the Inbox is empty');

        $this->task('Velo-Licht', 'inbox');
        $html = Livewire::actingAs($this->user)->test(Board::class)->html();

        $this->assertSame(1, substr_count($html, 'data-swipe-hint'), 'only in the phone sheet, not the desktop peek');
        $this->assertStringContainsString('wischen zum Sortieren', $html);
    }

    public function test_a_swipe_on_an_inbox_row_moves_it_with_undo(): void
    {
        $right = $this->task('Velo-Licht', 'inbox');
        $left = $this->task('Mama anrufen', 'inbox');

        // What item-swipe.js dispatches: the same event as "Verschieben nach" in the ⋯ menu.
        Livewire::actingAs($this->user)->test(ItemEditor::class)
            ->dispatch('item-move', id: $right->id, list: 'todos')
            ->assertSet('undo.id', $right->id)
            ->dispatch('item-move', id: $left->id, list: 'tasks');

        $this->assertSame('todos', $right->fresh()->list);
        $this->assertSame('tasks', $left->fresh()->list);
    }

    public function test_a_left_swipe_on_a_to_do_opens_the_editor(): void
    {
        $todo = $this->task('Mathe', 'todos');

        Livewire::actingAs($this->user)->test(ItemEditor::class)
            ->dispatch('item-edit', id: $todo->id)
            ->assertSet('taskId', $todo->id)
            ->assertSet('open', true);
    }

    public function test_the_right_swipe_uses_the_rows_own_start_button(): void
    {
        $todo = $this->task('Mathe', 'todos');
        $html = Livewire::actingAs($this->user)->test(Board::class)->html();

        // item-swipe.js clicks [data-action="start"] inside the swiped row; every Stapel To-do row has one.
        preg_match('/<li\b[^>]*wire:key="stapel-board-item-'.$todo->id.'".*?<\/li>/s', $html, $m);
        $this->assertNotEmpty($m);
        $this->assertStringContainsString('data-action="start"', $m[0]);
    }
}
