<?php

namespace Tests\Feature\Release;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Decision d46-tour "once": existing users see the tour once at the switch, via a command the runbook runs. */
class ResetTourCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        if ($this->app->isDownForMaintenance()) {
            $this->artisan('up');
        }
        parent::tearDown();
    }

    public function test_in_maintenance_mode_it_clears_the_stamp_of_every_account_that_saw_the_tour(): void
    {
        $a = User::factory()->create();
        $b = User::factory()->create();
        $this->artisan('down')->assertSuccessful();

        $this->artisan('app:reset-tour')->expectsOutputToContain('2 account(s)')->assertSuccessful();

        $this->assertTrue($a->fresh()->needsShellTour());
        $this->assertTrue($b->fresh()->needsShellTour());
    }

    public function test_it_only_clears_the_stamp_and_nothing_else_of_the_account(): void
    {
        $user = User::factory()->create(['theme' => 'sonne', 'locale' => 'en']);
        $this->artisan('down')->assertSuccessful();

        $this->artisan('app:reset-tour')->assertSuccessful();

        $fresh = $user->fresh();
        $this->assertSame('sonne', $fresh->theme);
        $this->assertSame('en', $fresh->locale);
        $this->assertSame($user->email, $fresh->email);
    }

    public function test_a_new_account_that_never_saw_the_tour_is_not_touched(): void
    {
        $new = User::factory()->unseenTour()->create();
        $this->artisan('down')->assertSuccessful();

        $this->artisan('app:reset-tour')->expectsOutputToContain('0 account(s)')->assertSuccessful();

        $this->assertTrue($new->fresh()->needsShellTour());
    }

    public function test_the_tour_opens_for_a_reset_account_and_not_twice(): void
    {
        $user = User::factory()->create();
        $this->artisan('down')->assertSuccessful();
        $this->artisan('app:reset-tour')->assertSuccessful();
        $this->artisan('up')->assertSuccessful();

        $this->actingAs($user)->get(route('shell.board'))->assertOk();
        \Livewire\Livewire::actingAs($user->fresh())->test(\App\Livewire\Shell\Tour::class)
            ->assertSet('open', true)
            ->call('finish');

        $this->assertFalse($user->fresh()->needsShellTour());
    }

    public function test_a_live_app_refuses_without_force(): void
    {
        $user = User::factory()->create();

        $this->artisan('app:reset-tour')->assertFailed();

        $this->assertFalse($user->fresh()->needsShellTour());
    }

    public function test_force_resets_a_live_app(): void
    {
        $user = User::factory()->create();

        $this->artisan('app:reset-tour --force')->assertSuccessful();

        $this->assertTrue($user->fresh()->needsShellTour());
    }

    public function test_dry_run_counts_and_changes_nothing(): void
    {
        $user = User::factory()->create();

        $this->artisan('app:reset-tour --dry-run')->expectsOutputToContain('Would reset the tour for 1 account(s)')->assertSuccessful();

        $this->assertFalse($user->fresh()->needsShellTour());
    }
}
