<?php

namespace Tests\Feature\Refactor;

use App\Models\Reminder;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Decision 4 (Niels, 2026-12-17): a date while capturing. The capture line recognises it in the text or the date
 * chip picks it (resources/js/capture-date.js, its cases in tests/js); the server takes it only as explicit
 * `due_on` + `due_kind` and never guesses from the text. "Muss bis" is the hard deadline, "Wäre schön bis" the
 * soft one.
 */
class CaptureDueTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('de');
        Carbon::setTestNow('2026-12-17 10:00:00'); // a Thursday
        $this->user = User::factory()->create();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_muss_bis_is_the_hard_deadline_and_the_answer_says_it(): void
    {
        $id = $this->actingAs($this->user)->postJson('/board/capture', ['text' => 'Steuern', 'due_on' => '2026-12-18', 'due_kind' => 'hard'])
            ->assertCreated()
            ->assertJson(['message' => 'In der Inbox. Muss bis morgen.'])
            ->json('id');

        $task = Task::find($id);
        $this->assertSame('Steuern', $task->title);
        $this->assertSame('2026-12-18', $task->hard_deadline->toDateString());
        $this->assertNull($task->soft_deadline);
        $this->assertSame('2026-12-18', $task->deadline->toDateString(), 'the old column follows (two-step rename)');
    }

    public function test_waere_schoen_bis_is_the_soft_deadline_in_any_list(): void
    {
        $id = $this->actingAs($this->user)->postJson('/board/capture', ['text' => 'Präsentation', 'target' => 'tasks', 'due_on' => '2026-12-23', 'due_kind' => 'soft'])
            ->assertCreated()
            ->assertJsonPath('message', 'Bei den Tasks. Wäre schön bis Mittwoch.')
            ->json('id');

        $task = Task::find($id);
        $this->assertSame('2026-12-23', $task->soft_deadline->toDateString());
        $this->assertNull($task->hard_deadline);
    }

    public function test_no_date_is_no_deadline(): void
    {
        $id = $this->actingAs($this->user)->postJson('/board/capture', ['text' => 'Steuern bis Freitag'])->assertCreated()->json('id');

        $task = Task::find($id);
        $this->assertSame('Steuern bis Freitag', $task->title, 'the server never reads dates out of the text');
        $this->assertNull($task->hard_deadline);
        $this->assertNull($task->soft_deadline);
    }

    public function test_a_wrong_date_is_refused_with_a_plain_message_and_nothing_is_saved(): void
    {
        $this->actingAs($this->user)->postJson('/board/capture', ['text' => 'Alt', 'due_on' => '2026-12-16', 'due_kind' => 'hard'])
            ->assertUnprocessable()->assertJsonValidationErrors(['due_on' => 'Dieses Datum ist schon vorbei.']);
        $this->actingAs($this->user)->postJson('/board/capture', ['text' => 'Ohne Art', 'due_on' => '2026-12-20'])
            ->assertUnprocessable()->assertJsonValidationErrors('due_kind');
        $this->actingAs($this->user)->postJson('/board/capture', ['text' => 'Falsch', 'due_on' => '20.12.2026', 'due_kind' => 'soft'])
            ->assertUnprocessable()->assertJsonValidationErrors('due_on');
        $this->actingAs($this->user)->postJson('/board/capture', ['text' => 'Falsch', 'due_on' => '2026-12-20', 'due_kind' => 'maybe'])
            ->assertUnprocessable()->assertJsonValidationErrors('due_kind');

        $this->assertSame(0, Task::count());
    }

    public function test_a_reminder_keeps_its_own_day(): void
    {
        $this->actingAs($this->user)->postJson('/board/capture', [
            'text' => 'Anrufen', 'target' => 'reminder', 'remind_on' => '2026-12-19', 'due_on' => '2026-12-20', 'due_kind' => 'hard',
        ])->assertCreated();

        $this->assertSame(1, Reminder::count());
        $this->assertSame(0, Task::count());
    }

    public function test_the_capture_line_brings_the_date_chip_and_the_persons_today(): void
    {
        $this->actingAs($this->user)->get('/board')
            ->assertOk()
            ->assertSee('data-capture-due', false)
            ->assertSee('data-capture-due-add', false)
            ->assertSee('data-capture-due-toggle', false)
            ->assertSee('"today":"2026-12-17"', false)
            ->assertSee('data-capture-due-day="2026-12-17"', false)
            ->assertSee('Muss bis')
            ->assertSee('Wäre schön bis');
    }
}
