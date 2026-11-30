<?php

namespace Tests\Feature\Refactor;

use App\Livewire\Shell\Board;
use App\Models\Task;
use App\Models\User;
use App\Planning\Session\Phase;
use App\Planning\Size;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Step 3.6 (review rounds 0 to 4 of phase 3): regression tests for the findings fixed there.
 */
class Review36Test extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('de');
        $this->user = User::factory()->create(['timezone_offset' => 1, 'timezone_auto_dst' => true]);
    }

    private function task(string $title, array $extra = []): Task
    {
        return Task::forceCreate(array_merge(['user_id' => $this->user->id, 'title' => $title, 'list' => 'tasks', 'size' => Size::Long, 'sort_order' => 0], $extra));
    }

    /** B110: "Ist jetzt Quick." belongs to the session it was said in; it must not follow the user to the board. */
    public function test_a_notice_from_inside_a_session_does_not_outlive_the_session(): void
    {
        $task = $this->task('Laborbericht');

        $board = Livewire::actingAs($this->user)->test(Board::class)
            ->call('start', $task->id)
            ->call('shrink', $task->id);
        $this->assertNotNull($board->get('notice'));

        $board->call('stop');
        $this->assertNull($board->get('notice'));
        $this->assertSame(Phase::Idle, $board->instance()->session->phase);
    }

    public function test_a_notice_is_cleared_when_the_task_is_done(): void
    {
        $task = $this->task('Laborbericht');

        $board = Livewire::actingAs($this->user)->test(Board::class)
            ->call('start', $task->id)
            ->call('shrink', $task->id);
        $this->assertNotNull($board->get('notice'));

        $board->call('done');
        $this->assertNull($board->get('notice'));
    }

    /**
     * B111: the idea card's Start button is gone once the session stands. A click expression resolves `$root`
     * from the clicked button, so the fold's callback must keep the real root from before the click (the
     * console showed "Cannot read properties of undefined (reading 'dataset')" after "Jetzt machen").
     */
    public function test_the_fold_keeps_its_root_for_the_callback_after_the_button_is_gone(): void
    {
        $js = file_get_contents(resource_path('js/app.js'));

        $this->assertStringContainsString('const root = this.$root;', $js);
        $this->assertStringContainsString("root.dataset.shellMode !== 'session'", $js);
        $this->assertStringNotContainsString("this.\$root.dataset.shellMode !== 'session'", $js);
    }
}
