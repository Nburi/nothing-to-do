<?php

namespace Tests\Feature\Refactor;

use App\Livewire\Shell\Ideas;
use App\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * TEST_NOTES item 1: confirmations like "Rückgängig gemacht." stayed on screen. Every toast and notice
 * now goes through one shared Alpine piece, autoDismiss (resources/js/toast-timer.js): it hides the
 * message after a while, longer when it offers "Rückgängig", and stops the clock while the message is
 * hovered or focused. The timing itself is checked in the browser; these tests keep every message on
 * the shared piece, so no page can fall back to a copy without a timer again.
 */
class ToastAutoDismissTest extends TestCase
{
    use RefreshDatabase;

    /** Every view that shows a transient confirmation, toast or notice. */
    private const MESSAGE_VIEWS = [
        'livewire/shell/board.blade.php',
        'livewire/shell/week.blade.php',
        'livewire/shell/project-page.blade.php',
        'livewire/shell/group-page.blade.php',
        'livewire/shell/projects.blade.php',
        'livewire/shell/ideas.blade.php',
        'livewire/shell/categories.blade.php',
        'livewire/shell/crunch.blade.php',
        'livewire/shell/inbox-sort.blade.php',
        'livewire/shell/item-editor.blade.php',
        'livewire/shell/capture-tokens.blade.php',
        'livewire/overdue-rescue.blade.php',
        'livewire/feature-announcement-toast.blade.php',
        'livewire/partials/schedule-strip.blade.php',
        'shell/deadline-offer.blade.php',
        'profile/partials/update-password-form.blade.php',
        'profile/partials/update-profile-information-form.blade.php',
    ];

    public function test_every_message_view_uses_the_shared_auto_dismiss(): void
    {
        foreach (self::MESSAGE_VIEWS as $view) {
            $this->assertStringContainsString('autoDismiss(', File::get(resource_path('views/'.$view)), $view.' does not use autoDismiss');
        }
    }

    public function test_no_view_hides_a_message_with_its_own_timer(): void
    {
        foreach (File::allFiles(resource_path('views')) as $file) {
            $html = $file->getContents();
            $this->assertDoesNotMatchRegularExpression('/x-init="setTimeout\(\(\) => (\$wire|show = false)/', $html, $file->getRelativePathname().' hides a message with its own timer');
        }
    }

    public function test_the_capture_toast_and_the_step_note_use_the_shared_clock(): void
    {
        $this->assertStringContainsString('data-capture-toast', File::get(resource_path('views/shell/capture-sheet.blade.php')));
        $this->assertStringContainsString('dismissTimer(', File::get(resource_path('js/app.js')));
        $this->assertStringContainsString('dismissTimer(', File::get(resource_path('js/step-drag.js')));
    }

    public function test_an_undo_notice_and_its_undone_line_both_hide_themselves(): void
    {
        app()->setLocale('de');
        $this->travelTo(CarbonImmutable::parse('2026-11-14 10:00', 'Europe/Zurich'));
        $user = User::factory()->create(['timezone_offset' => 1, 'timezone_auto_dst' => true]);
        $task = Task::forceCreate(['user_id' => $user->id, 'title' => 'Kompass-App skizzieren', 'list' => 'later']);

        $component = Livewire::actingAs($user)->test(Ideas::class)
            ->call('done', $task->id)
            ->assertSeeHtml("autoDismiss({ undo: true, call: 'dismiss' })");

        // "Zurückgeholt." was the line that stayed: it is a plain confirmation now, with its own clock.
        $component->call('undoDone')
            ->assertSee('Zurückgeholt.')
            ->assertSeeHtml("autoDismiss({ undo: false, call: 'dismiss' })");

        // What the clock calls when the time is up.
        $component->call('dismiss')->assertSet('notice', null)->assertDontSee('Zurückgeholt.');
    }
}
