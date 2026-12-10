<?php

namespace Tests\Feature\Refactor;

use App\Models\Reminder;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * TEST_NOTES item 6: the capture sheet's optional targets (To-do, Task, Später, Erinnerung).
 * No target is the Inbox; the target is validated on the server; "Rückgängig" takes back exactly
 * what the capture made, through the signed URL it answered with.
 */
class ShellCaptureTargetsTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('de');
        $this->user = User::factory()->create();
    }

    public function test_a_target_files_the_line_straight_into_that_list(): void
    {
        foreach (['todos' => 'Bei den To-dos.', 'tasks' => 'Bei den Tasks.', 'later' => 'Bei Später.'] as $list => $message) {
            $id = $this->actingAs($this->user)->postJson('/board/capture', ['text' => "Neu {$list}", 'target' => $list])
                ->assertCreated()
                ->assertJson(['list' => $list, 'inbox' => 0, 'message' => $message])
                ->json('id');

            $task = Task::find($id);
            $this->assertSame($list, $task->list);
            $this->assertNotNull($task->board_position, 'a direct capture joins the board order like a move');
        }
    }

    public function test_no_target_still_means_the_inbox(): void
    {
        $this->actingAs($this->user)->postJson('/board/capture', ['text' => 'Gedanke', 'target' => null])
            ->assertCreated()
            ->assertJson(['list' => 'inbox', 'inbox' => 1, 'message' => 'In der Inbox.']);
    }

    public function test_an_unknown_target_is_refused_and_nothing_is_made(): void
    {
        foreach (['inbox', 'projects', 'reminders', 'TODOS', 1] as $target) {
            $this->actingAs($this->user)->postJson('/board/capture', ['text' => 'x', 'target' => $target])
                ->assertStatus(422)
                ->assertJsonValidationErrors('target');
        }

        $this->assertSame(0, Task::withTrashed()->count());
    }

    public function test_an_empty_line_with_a_target_is_refused_with_the_capture_message(): void
    {
        $this->actingAs($this->user)->postJson('/board/capture', ['text' => '  ', 'target' => 'tasks'])
            ->assertStatus(422)
            ->assertJsonPath('errors.text.0', 'Da steht noch nichts. Schreib oder diktier einen Gedanken.');

        $this->assertSame(0, Task::withTrashed()->count());
    }

    public function test_a_reminder_needs_a_day_and_lands_on_it(): void
    {
        $this->actingAs($this->user)->postJson('/board/capture', ['text' => 'Turnsachen', 'target' => 'reminder'])
            ->assertStatus(422)
            ->assertJsonPath('errors.remind_on.0', 'Wähl einen Tag für die Erinnerung.');

        $tomorrow = $this->user->localToday()->addDay()->toDateString();
        $this->postJson('/board/capture', ['text' => 'Turnsachen', 'target' => 'reminder', 'remind_on' => $tomorrow])
            ->assertCreated()
            ->assertJson(['title' => 'Turnsachen', 'message' => 'Erinnerung für morgen.']);

        $this->assertSame($tomorrow, Reminder::sole()->remind_on->toDateString());
        $this->assertSame(0, Task::count(), 'a reminder is not a task');

        $yesterday = $this->user->localToday()->subDay()->toDateString();
        $this->postJson('/board/capture', ['text' => 'Zu spät', 'target' => 'reminder', 'remind_on' => $yesterday])
            ->assertStatus(422);
        $this->assertSame(1, Reminder::count());
    }

    public function test_undo_takes_back_a_direct_capture_through_its_signed_url_only(): void
    {
        $answer = $this->actingAs($this->user)->postJson('/board/capture', ['text' => 'Mathe', 'target' => 'todos'])->json();

        // Without the signature only untouched Inbox items can go, so a To-do stays.
        $this->deleteJson("/board/capture/{$answer['id']}")->assertNotFound();
        $this->assertNotNull(Task::find($answer['id']));

        $this->deleteJson($answer['undo_url'])->assertOk()->assertJson(['message' => 'Zurückgenommen.']);
        $this->assertNull(Task::withTrashed()->find($answer['id']));
    }

    public function test_a_signed_undo_url_is_bound_to_its_own_item_and_user(): void
    {
        $answer = $this->actingAs($this->user)->postJson('/board/capture', ['text' => 'Mein To-do', 'target' => 'tasks'])->json();
        $other = Task::forceCreate(['user_id' => $this->user->id, 'title' => 'Anderes', 'list' => 'tasks']);

        // Pointing the signed URL at another task breaks the signature.
        $this->deleteJson(str_replace("/{$answer['id']}?", "/{$other->id}?", $answer['undo_url']))->assertNotFound();
        $this->assertNotNull($other->fresh());

        $this->actingAs(User::factory()->create())->deleteJson($answer['undo_url'])->assertNotFound();
        $this->assertNotNull(Task::find($answer['id']));
    }

    public function test_undo_of_a_reminder_works_only_with_its_signed_url(): void
    {
        $tomorrow = $this->user->localToday()->addDay()->toDateString();
        $answer = $this->actingAs($this->user)->postJson('/board/capture', ['text' => 'Schuhe', 'target' => 'reminder', 'remind_on' => $tomorrow])->json();

        $this->deleteJson("/board/capture/reminder/{$answer['id']}")->assertForbidden();
        $this->assertSame(1, Reminder::count());

        $this->deleteJson($answer['undo_url'])->assertOk();
        $this->assertSame(0, Reminder::count());
    }

    public function test_the_sheet_offers_the_targets_and_reminder_days(): void
    {
        $html = $this->actingAs($this->user)->get('/board')->assertOk()->getContent();

        foreach (['todos', 'tasks', 'later', 'reminder'] as $target) {
            $this->assertStringContainsString('data-capture-target="'.$target.'"', $html);
        }
        $this->assertStringContainsString('data-capture-day="'.$this->user->localToday()->addDay()->toDateString().'"', $html);
        $this->assertStringContainsString('>Morgen<', $html);
        $this->assertStringContainsString('>Übermorgen<', $html);
    }
}
