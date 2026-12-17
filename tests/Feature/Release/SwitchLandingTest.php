<?php

namespace Tests\Feature\Release;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Runbook D5: after the switch everybody lands on /board. Before it (APP_SWITCHED off) nothing moves,
 * so the code can ship ahead of the switch night without touching users who are still on the old app.
 */
class SwitchLandingTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_flag_is_off_by_default(): void
    {
        $this->assertFalse(config('app.switched'));
    }

    public function test_before_the_switch_every_entry_leads_to_the_old_board(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/')->assertRedirect(route('app'));
        $this->actingAs($user)->get('/dashboard')->assertRedirect(route('app'));
    }

    public function test_before_the_switch_a_chosen_default_page_still_counts(): void
    {
        $user = User::factory()->create(['default_page' => 'weekplan']);

        $this->actingAs($user)->get('/')->assertRedirect(route('weekplan'));
    }

    public function test_after_the_switch_the_home_page_leads_to_the_new_board(): void
    {
        config(['app.switched' => true]);

        $this->actingAs(User::factory()->create())->get('/')->assertRedirect(route('shell.board'));
    }

    public function test_after_the_switch_the_dashboard_leads_to_the_new_board(): void
    {
        config(['app.switched' => true]);

        $this->actingAs(User::factory()->create())->get('/dashboard')->assertRedirect(route('shell.board'));
    }

    public function test_after_the_switch_a_chosen_default_page_of_the_old_app_ends_in_the_new_board_too(): void
    {
        config(['app.switched' => true]);
        $user = User::factory()->create(['default_page' => 'weekplan']);

        $this->assertSame('shell.board', $user->defaultLandingRouteName());
        $this->actingAs($user)->get('/')->assertRedirect(route('shell.board'));
    }

    public function test_after_the_switch_the_login_ends_on_the_new_board(): void
    {
        config(['app.switched' => true]);
        $user = User::factory()->create(['password' => bcrypt('secret-pass-1')]);

        // Login goes through /dashboard, which then forwards (one more hop).
        $this->post('/login', ['email' => $user->email, 'password' => 'secret-pass-1'])
            ->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticatedAs($user);
        $this->get('/dashboard')->assertRedirect(route('shell.board'));
    }

    /** Persona review 2026-12-17: a new account after the switch went to the old /app/onboarding. */
    public function test_after_the_switch_a_new_registration_lands_on_the_new_board_not_the_old_tutorial(): void
    {
        config(['app.switched' => true]);

        $this->post('/register', [
            'name' => 'Neu', 'email' => 'neu@example.test', 'password' => 'secret-pass-12', 'password_confirmation' => 'secret-pass-12',
        ])->assertRedirect(route('shell.board', absolute: false));
        $this->assertAuthenticated();
    }

    public function test_before_the_switch_a_new_registration_still_gets_the_old_tutorial(): void
    {
        $this->post('/register', [
            'name' => 'Neu', 'email' => 'neu@example.test', 'password' => 'secret-pass-12', 'password_confirmation' => 'secret-pass-12',
        ])->assertRedirect(route('onboarding', absolute: false));
    }

    public function test_before_the_switch_the_login_still_lands_on_the_old_board(): void
    {
        $user = User::factory()->create(['password' => bcrypt('secret-pass-1')]);

        $this->post('/login', ['email' => $user->email, 'password' => 'secret-pass-1'])
            ->assertRedirect(route('dashboard', absolute: false));
        $this->get('/dashboard')->assertRedirect(route('app'));
    }

    public function test_a_guest_still_sees_the_welcome_page_and_the_dashboard_bounces_to_login(): void
    {
        config(['app.switched' => true]);

        $this->get('/')->assertOk();
        $this->get('/dashboard')->assertRedirect(route('app'));
    }

    public function test_the_old_board_stays_reachable_after_the_switch(): void
    {
        config(['app.switched' => true]);

        $this->actingAs(User::factory()->create())->get(route('app'))->assertOk();
    }
}
