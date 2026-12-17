<?php

namespace Tests\Feature\Refactor;

use App\Livewire\Shell\Board;
use App\Models\Task;
use App\Models\User;
use App\Planning\Session\Phase;
use App\Planning\Size;
use App\Services\FocusSession;
use App\Services\Planning\EveningReset;
use Carbon\CarbonImmutable;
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
        $this->user = User::factory()->create(['timezone_offset' => 1, 'timezone_auto_dst' => true, 'show_time_tools' => true]); // decision 5: these tests look at the time tools
    }

    private function task(string $title, array $extra = []): Task
    {
        return Task::forceCreate(array_merge(['user_id' => $this->user->id, 'title' => $title, 'list' => 'tasks', 'size' => Size::Long, 'sort_order' => 0], $extra));
    }

    /** Round finding: "Ist jetzt Quick." belongs to the session it was said in; it must not follow the user to the board. */
    public function test_a_notice_from_inside_a_session_does_not_outlive_the_session(): void
    {
        $task = $this->task('Laborbericht');

        $board = Livewire::actingAs($this->user)->test(Board::class)
            ->call('start', $task->id)
            ->call('shrink', $task->id);
        $this->assertNotNull($board->get('notice'));
        $inSession = $board->get('notice');

        // Since the persona review the stop says so itself; the session's own notice must still not follow.
        $board->call('stop');
        $this->assertNotSame($inSession, $board->get('notice'));
        $this->assertSame('Session beendet. „Laborbericht“ bleibt offen.', $board->get('notice'));
        $this->assertSame(Phase::Idle, $board->instance()->session->phase);
    }

    public function test_a_notice_is_cleared_when_the_task_is_done(): void
    {
        $task = $this->task('Laborbericht');

        $board = Livewire::actingAs($this->user)->test(Board::class)
            ->call('start', $task->id)
            ->call('shrink', $task->id);
        $this->assertNotNull($board->get('notice'));

        // The session's own notice is gone; Done says only what it did (and offers Rückgängig, O11).
        $board->call('done');
        $this->assertSame('Erledigt: Laborbericht.', $board->get('notice'));
    }

    /**
     * Round finding: the idea card's Start button is gone once the session stands. A click expression resolves `$root`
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

    /** Round finding: the second tab pressed Done on a session the first tab already ended. Say so. */
    public function test_done_pause_and_resume_on_a_session_that_is_gone_say_so(): void
    {
        $task = $this->task('Laborbericht');

        $board = Livewire::actingAs($this->user)->test(Board::class)->call('start', $task->id);
        app(FocusSession::class)->stop($this->user, CarbonImmutable::now()); // the other tab ends it

        foreach (['done', 'pause', 'resume'] as $action) {
            $board->set('notice', null)->call($action)->assertSet('notice', __('shell.errors.session_gone'));
        }
        $this->assertFalse($task->fresh()->is_completed);
    }

    public function test_done_inside_a_running_session_still_completes_the_task_and_only_says_so(): void
    {
        $task = $this->task('Laborbericht');

        $board = Livewire::actingAs($this->user)->test(Board::class)->call('start', $task->id)->call('done');

        $this->assertTrue($task->fresh()->is_completed);
        $board->assertSet('notice', 'Erledigt: Laborbericht.');
    }

    /** Round finding: "Welcome, nothing here yet" is wrong on the evening the last task was finished. */
    public function test_the_welcome_card_does_not_show_after_the_last_task_was_finished_today(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-09 10:00', 'Europe/Zurich'));
        $this->actingAs($this->user)->get('/board')->assertSee(__('shell.empty_board.title'));

        $task = $this->task('Laborbericht');
        app(FocusSession::class)->start($this->user, $task->id, CarbonImmutable::now());
        app(FocusSession::class)->done($this->user, $task->id, CarbonImmutable::now());
        app(FocusSession::class)->stop($this->user, CarbonImmutable::now());

        $this->actingAs($this->user)->get('/board')
            ->assertDontSee(__('shell.empty_board.title'))
            ->assertSee(__('shell.outside_blocks.title'));
    }

    /** Round finding: with one idea only, "Andere" would just use it up for the day. */
    public function test_another_idea_is_offered_only_when_there_is_another_one(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-09 10:00', 'Europe/Zurich')); // a free day, no reset yet
        $this->task('Kompass-App skizzieren', ['list' => 'later', 'size' => null, 'sort_order' => 1]);

        $this->actingAs($this->user)->get('/board')
            ->assertSee('data-idea="whole-day"', false)
            ->assertDontSee('wire:click="anotherIdea"', false);

        $this->task('Fotoalbum Sommer', ['list' => 'later', 'size' => null, 'sort_order' => 2]);

        $this->actingAs($this->user)->get('/board')->assertSee('wire:click="anotherIdea"', false);
    }

    /** Round finding: a hand-started reset has no "Überspringen"; Escape ends it, the way the screen reads. */
    public function test_a_running_reset_ends_with_escape(): void
    {
        app(EveningReset::class)->begin($this->user, CarbonImmutable::now());

        $this->actingAs($this->user)->get('/board')
            ->assertSee('data-reset-stage="running"', false)
            ->assertSee('keydown.escape.window="$wire.closeReset()"', false);

        app(EveningReset::class)->close($this->user, CarbonImmutable::now());
        app(EveningReset::class)->answerBattery($this->user, null);
        $this->actingAs($this->user)->get('/board')->assertDontSee('data-reset-stage', false);

        $offer = User::factory()->create();
        $this->actingAs($offer)->get('/board?reset=1')
            ->assertSee('data-reset-stage="offer"', false)
            ->assertDontSee('keydown.escape.window="$wire.closeReset()"', false);
    }

    /** Round finding: a 200 character title must not push Fertig below the fold. */
    public function test_a_very_long_session_title_is_clamped_and_still_readable_in_full(): void
    {
        $title = str_repeat('Lorem ipsum äöü ', 14);
        $task = $this->task(trim($title));
        app(FocusSession::class)->start($this->user, $task->id, CarbonImmutable::now());

        $this->actingAs($this->user)->get('/board')
            ->assertSee('line-clamp-5', false)
            ->assertSee('title="'.trim($title).'"', false);
    }

    /** Round finding: a notice goes away by itself instead of covering the top of the board until it is closed. */
    public function test_a_notice_dismisses_itself(): void
    {
        $board = Livewire::actingAs($this->user)->test(Board::class)->set('notice', 'Kleiner geht nicht.');

        // The shared clock (toast-timer.js, TEST_NOTES item 1) clears it; it waits while the notice is hovered or focused.
        $board->assertSeeHtml("autoDismiss({ clear: 'notice' })");
    }

    /** Round finding: a failed action says so in plain words (the 500 used to show Livewire's raw frame, a dropped connection nothing). */
    public function test_a_failed_request_has_one_calm_message_and_no_raw_error(): void
    {
        $page = $this->actingAs($this->user)->get('/board')->getContent();
        $this->assertStringContainsString(json_encode(__('capture.request_failed'), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP), $page);

        $js = file_get_contents(resource_path('js/app.js'));
        $this->assertStringContainsString("Alpine?.store('capture')?.failed()", $js);
        $this->assertStringContainsString('if (response?.status === 419) return;', $js); // the expired page keeps Livewire's reload prompt
        $this->assertStringContainsString('failed() {', $js);
    }

    public function test_shrink_says_why_it_cannot_go_further(): void
    {
        $task = $this->task('Laborbericht', ['size' => Size::Quick]);

        Livewire::actingAs($this->user)->test(Board::class)
            ->call('start', $task->id)
            ->call('shrink', $task->id)
            ->assertSet('notice', __('shell.cannot_shrink'));
        $this->assertStringContainsString('kleinste', __('shell.cannot_shrink'));
    }

    /**
     * Round 4 (user simulation): in a session on the desktop, C and the rail's + did nothing. The folded
     * board keeps its top bar in the page, inert and invisible; the capture store found that field because it
     * has a box and focused it. A field inside an inert region must not count.
     */
    public function test_capture_ignores_the_inline_field_of_the_folded_board(): void
    {
        $js = file_get_contents(resource_path('js/app.js'));

        $this->assertStringContainsString("el.getClientRects().length > 0 && !el.closest('[inert]')", $js);
    }
}
