<?php

namespace Tests\Feature\Refactor;

use App\Mcp\Exceptions\McpToolExecutionException;
use App\Mcp\McpServer;
use App\Models\EventCategory;
use App\Models\Task;
use App\Models\User;
use App\Services\Planning\WeekPlanEditor;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Step focus-flex, API and MCP parity: the mode setting, the session plan with its edits and reasons, the
 * length of a free session, setting a task aside outside a session and "Demnächst fällig".
 */
class FocusFlexApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('de');
        $this->travelTo(CarbonImmutable::parse('2026-11-09 20:00', 'Europe/Zurich'));
        $this->user = User::factory()->create(['timezone_offset' => 1, 'timezone_auto_dst' => true]);
        $this->token = $this->user->createToken('full')->plainTextToken;
        $deep = EventCategory::factory()->for($this->user)->pomodoro()->create();
        (new WeekPlanEditor)->addRepeating($this->user, [1, 2, 3, 4, 5], '19:30', '21:30', $deep->id);
    }

    public function test_the_mode_is_a_setting_of_me(): void
    {
        $api = $this->withToken($this->token);
        $api->getJson('/api/me')->assertOk()->assertJsonPath('focus_pomodoro', true)->assertJsonPath('focus_timer_up', false);

        $api->patchJson('/api/me', ['focus_pomodoro' => false, 'focus_timer_up' => true])->assertOk();
        $this->assertFalse($this->user->fresh()->focus_pomodoro);

        $api->patchJson('/api/me', ['focus_pomodoro' => 'maybe'])->assertUnprocessable();
    }

    public function test_the_session_carries_its_mode_clock_and_plan(): void
    {
        $this->user->forceFill(['focus_pomodoro' => false])->save();
        $a = $this->task('A', 0);
        $b = $this->task('B', 1);

        $api = $this->withToken($this->token);
        $api->postJson('/api/session/start', ['task_id' => $a->id])->assertOk()
            ->assertJsonPath('mode', 'free')
            ->assertJsonPath('remaining_seconds', 0)
            ->assertJsonPath('seconds_to_end', 90 * 60)
            ->assertJsonPath('plan.current.task_id', $a->id)
            ->assertJsonPath('plan.upcoming.0.task_id', $b->id)
            ->assertJsonPath('plan.work_minutes_left', 90);
    }

    public function test_the_plan_is_edited_over_rest(): void
    {
        $a = $this->task('A', 0);
        $b = $this->task('B', 1);
        $c = $this->task('C', 2);
        $extra = $this->task('Extra', 9, 'later');
        $api = $this->withToken($this->token);

        $api->postJson('/api/session/plan', ['task_id' => $extra->id])->assertStatus(409);

        $api->postJson('/api/session/start', ['task_id' => $a->id])->assertOk();
        $api->postJson('/api/session/plan', ['task_id' => $extra->id, 'minutes' => 15, 'position' => 0])->assertOk()
            ->assertJsonPath('plan.upcoming.0.task_id', $extra->id)
            ->assertJsonPath('plan.upcoming.0.minutes', 15);
        $api->patchJson("/api/session/plan/{$c->id}", ['position' => 0, 'minutes' => 40])->assertOk()
            ->assertJsonPath('plan.upcoming.0.task_id', $c->id)
            ->assertJsonPath('plan.upcoming.0.minutes', 40);
        $api->patchJson("/api/session/plan/{$c->id}", ['minutes' => 2])->assertUnprocessable();

        // Decision 8: „Blockiert durch“ only inside a project or group.
        $b->forceFill(['group_id' => \App\Models\TaskGroup::forceCreate(['user_id' => $b->user_id, 'name' => 'B', 'list' => 'tasks'])->id])->save();
        $api->postJson("/api/session/plan/{$b->id}/remove", ['reason' => 'blocked', 'title' => 'Vorher klären'])->assertOk()
            ->assertJsonPath('taken.task', $b->id)
            ->assertJsonPath('taken.record.reason', 'blocked');
        $blocker = Task::where('title', 'Vorher klären')->sole();
        $this->assertSame($blocker->id, $b->fresh()->waits_on_id);

        $api->postJson("/api/session/plan/{$c->id}/remove", ['reason' => 'waiting'])->assertUnprocessable()->assertJsonValidationErrors('days');

        $api->postJson("/api/session/plan/{$c->id}/now")->assertOk()->assertJsonPath('task_id', $c->id);

        $api->putJson('/api/session/length', ['minutes' => 60])->assertUnprocessable(); // a pomodoro session
    }

    public function test_a_task_from_someone_else_is_not_found(): void
    {
        $this->withToken($this->token)->postJson('/api/session/start', ['task_id' => $this->task('A', 0)->id]);
        $foreign = Task::forceCreate(['user_id' => User::factory()->create()->id, 'title' => 'Fremd', 'list' => 'tasks']);

        $this->withToken($this->token)->postJson('/api/session/plan', ['task_id' => $foreign->id])->assertNotFound();
    }

    public function test_set_aside_outside_a_session_and_bring_it_back(): void
    {
        $task = $this->task('Offerte', 0);
        $api = $this->withToken($this->token);

        $api->postJson("/api/tasks/{$task->id}/set-aside", ['reason' => 'waiting', 'note' => 'Meier', 'days' => 3])->assertOk()
            ->assertJsonPath('data.reason', 'waiting');
        $this->assertSame('2026-11-12', $task->fresh()->snoozed_until->toDateString());

        $api->deleteJson("/api/tasks/{$task->id}/set-aside")->assertOk();
        $this->assertNull($task->fresh()->snoozed_until);
        $this->assertNull($task->fresh()->waiting_for);
    }

    public function test_due_soon_over_rest(): void
    {
        $this->task('Freitag', 0, 'tasks', '2026-11-13');

        $this->withToken($this->token)->getJson('/api/due-soon')->assertOk()
            ->assertJsonPath('data.0.date', '2026-11-13')
            ->assertJsonPath('data.0.tasks.0.title', 'Freitag')
            ->assertJsonPath('data.0.tasks.0.hard', true);
    }

    public function test_mcp_tools_for_the_plan_reasons_settings_and_due_soon(): void
    {
        $server = app(McpServer::class);
        $all = fn () => true;
        $a = $this->task('A', 0);
        $b = $this->task('B', 1);
        $this->task('Freitag', 2, 'tasks', '2026-11-13');

        try {
            $server->call($this->user, $all, 'edit_session_plan', ['action' => 'add', 'task_id' => $b->id]);
            $this->fail('No session runs');
        } catch (McpToolExecutionException) {
        }

        $server->call($this->user, $all, 'update_settings', ['focus_pomodoro' => false]);
        $this->assertFalse($server->call($this->user, $all, 'get_settings', [])['focus_pomodoro']);

        $this->assertSame('free', $server->call($this->user, $all, 'control_session', ['action' => 'start', 'task_id' => $a->id])['mode']);
        $after = $server->call($this->user, $all, 'edit_session_plan', ['action' => 'length', 'minutes' => 45]);
        $this->assertSame(45, $after['length_minutes']);

        $removed = $server->call($this->user, $all, 'edit_session_plan', ['action' => 'remove', 'task_id' => $b->id, 'reason' => 'not_today']);
        $this->assertSame('not_today', $removed['taken']['record']['reason']);
        $this->assertNotContains($b->id, array_column($removed['plan']['upcoming'], 'task_id'));

        $set = $server->call($this->user, $all, 'set_aside_task', ['task_id' => $b->id, 'reason' => 'clear']);
        $this->assertSame($b->id, $set['task']['id']);
        $this->assertNull($b->fresh()->snoozed_until);

        $due = $server->call($this->user, $all, 'get_due_soon', []);
        $this->assertSame('Freitag', $due['days'][0]['tasks'][0]['title']);
        $this->assertSame('free', $server->call($this->user, $all, 'get_session', [])['mode']);

        $readOnly = fn (string $ability) => $ability === 'mcp:read';
        $names = collect($server->availableTools($this->user, $readOnly))->map->name();
        $this->assertContains('get_due_soon', $names);
        $this->assertNotContains('edit_session_plan', $names, 'writes need mcp:write');
        $this->assertNotContains('set_aside_task', $names);
    }

    private function task(string $title, int $sort, string $list = 'tasks', ?string $hard = null): Task
    {
        return Task::forceCreate(['user_id' => $this->user->id, 'title' => $title, 'list' => $list, 'sort_order' => $sort, 'board_position' => $sort, 'hard_deadline' => $hard]);
    }
}
