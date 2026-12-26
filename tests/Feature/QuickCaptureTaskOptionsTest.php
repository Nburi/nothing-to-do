<?php

namespace Tests\Feature;

use App\Livewire\QuickCapture;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Creating a task offers what the edit sheet offers: repeat, project, notes for group tasks, split. */
class QuickCaptureTaskOptionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_captures_a_repeating_task_and_does_not_carry_the_rule_over(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(QuickCapture::class)
            ->set('title', 'Blumen giessen')
            ->set('repeatRule', 'weekly')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('repeatRule', null);

        $this->assertDatabaseHas('tasks', ['title' => 'Blumen giessen', 'repeat_rule' => 'weekly']);
    }

    public function test_it_rejects_an_unknown_repeat_rule(): void
    {
        Livewire::actingAs(User::factory()->create())
            ->test(QuickCapture::class)
            ->set('title', 'X')
            ->set('repeatRule', 'hourly')
            ->call('save')
            ->assertHasErrors('repeatRule');
    }

    public function test_a_group_task_takes_a_repeat_rule(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(QuickCapture::class)
            ->call('setTarget', 'group')
            ->set('title', 'Folien')
            ->set('newGroupName', 'Vortrag')
            ->set('repeatRule', 'daily')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('tasks', ['title' => 'Folien', 'repeat_rule' => 'daily']);
    }

    public function test_it_captures_straight_into_a_project(): void
    {
        $user = User::factory()->create();
        $project = $user->projects()->create(['name' => 'Umzug', 'sort_order' => 0]);

        Livewire::actingAs($user)
            ->test(QuickCapture::class)
            ->set('title', 'Kisten holen')
            ->set('projectId', $project->id)
            ->set('duration', 30)
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('projectId', null);

        $this->assertDatabaseHas('tasks', [
            'title' => 'Kisten holen',
            'list' => 'projects',
            'project_id' => $project->id,
            'duration_minutes' => 30,
        ]);
    }

    public function test_it_rejects_someone_elses_project(): void
    {
        $foreign = User::factory()->create()->projects()->create(['name' => 'Fremd', 'sort_order' => 0]);

        Livewire::actingAs(User::factory()->create())
            ->test(QuickCapture::class)
            ->set('title', 'X')
            ->set('projectId', $foreign->id)
            ->call('save')
            ->assertHasErrors('projectId');

        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_capture_and_split_creates_the_task_and_opens_the_split_sheet(): void
    {
        $user = User::factory()->create(['planner_enabled' => true]);

        $component = Livewire::actingAs($user)
            ->test(QuickCapture::class)
            ->call('setTarget', 'tasks')
            ->set('title', 'Vortrag schreiben')
            ->call('saveAndSplit')
            ->assertHasNoErrors();

        $task = $user->tasks()->sole();
        $component->assertDispatched('open-split-sheet', taskId: $task->id)
            ->assertDispatched('quick-capture-close');
    }

    public function test_capture_and_split_leaves_the_panel_alone_when_the_task_cannot_be_split(): void
    {
        $user = User::factory()->create(['planner_enabled' => false]);

        Livewire::actingAs($user)
            ->test(QuickCapture::class)
            ->call('setTarget', 'tasks')
            ->set('title', 'Ohne Planer')
            ->call('saveAndSplit')
            ->assertNotDispatched('open-split-sheet')
            ->assertNotDispatched('quick-capture-close');
    }
}
