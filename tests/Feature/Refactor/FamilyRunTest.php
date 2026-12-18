<?php

namespace Tests\Feature\Refactor;

use App\Models\User;
use App\Support\TimezoneDefaults;
use Illuminate\Auth\Events\Login;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

/**
 * The hub's family run (2026-12-17, docs/review/family-run.md in the hub): what nothing-to-do had to fix.
 */
class FamilyRunTest extends TestCase
{
    use RefreshDatabase;

    // ---- 1: the time zone of a new account ----------------------------------------------------

    public function test_a_zone_becomes_its_winter_offset_and_auto_dst(): void
    {
        $this->assertSame(['timezone' => 'Europe/Zurich', 'timezone_offset' => 1.0, 'timezone_auto_dst' => true], TimezoneDefaults::forZone('Europe/Zurich'));
        $this->assertSame(['timezone' => 'America/New_York', 'timezone_offset' => -5.0, 'timezone_auto_dst' => true], TimezoneDefaults::forZone('America/New_York'));
        $this->assertSame(['timezone' => 'Asia/Tokyo', 'timezone_offset' => 9.0, 'timezone_auto_dst' => false], TimezoneDefaults::forZone('Asia/Tokyo'));
        $this->assertSame(['timezone' => 'Australia/Sydney', 'timezone_offset' => 10.0, 'timezone_auto_dst' => true], TimezoneDefaults::forZone('Australia/Sydney'));
        // Round 2: half hours stay exact (decimal column).
        $this->assertSame(['timezone' => 'Asia/Kolkata', 'timezone_offset' => 5.5, 'timezone_auto_dst' => false], TimezoneDefaults::forZone('Asia/Kolkata'));
    }

    public function test_a_registration_without_the_browser_fields_takes_the_cookie_or_zurich(): void
    {
        $this->withUnencryptedCookie('tz', 'Europe/London')->post('/register', [
            'name' => 'Markus', 'email' => 'markus@example.test', 'password' => 'Ein-gutes-Passwort-1', 'password_confirmation' => 'Ein-gutes-Passwort-1',
        ])->assertRedirect();
        $london = User::where('email', 'markus@example.test')->sole();
        $this->assertSame([0, true, 'Europe/London'], [(int) $london->timezone_offset, (bool) $london->timezone_auto_dst, $london->timezone]);

        auth()->logout();
        $this->withUnencryptedCookie('tz', 'Not/AZone')->post('/register', [
            'name' => 'Dario', 'email' => 'dario@example.test', 'password' => 'Ein-gutes-Passwort-1', 'password_confirmation' => 'Ein-gutes-Passwort-1',
        ])->assertRedirect();
        $zurich = User::where('email', 'dario@example.test')->sole();
        $this->assertSame([1, true], [(int) $zurich->timezone_offset, (bool) $zurich->timezone_auto_dst], 'no usable zone: Europe/Zurich');
    }

    public function test_an_account_the_hub_just_created_gets_the_zone_and_an_old_one_keeps_its_own(): void
    {
        $request = Request::create('/auth/hub/callback', 'GET', [], ['tz' => 'America/New_York']);

        $new = User::factory()->create(['timezone_offset' => 0, 'timezone_auto_dst' => false, 'hub_sub' => 'hub-markus']);
        $this->assertTrue($new->wasRecentlyCreated);
        TimezoneDefaults::applyToNewAccount($new, $request);
        $this->assertSame([-5, true, 'America/New_York'], [(int) $new->fresh()->timezone_offset, (bool) $new->fresh()->timezone_auto_dst, $new->fresh()->timezone]);

        // The Login event wires it in (an account found again is not touched).
        $old = User::query()->whereKey(User::factory()->create(['timezone_offset' => 0, 'timezone_auto_dst' => false])->id)->sole();
        event(new Login('web', $old, false));
        $this->assertSame(0, (int) $old->fresh()->timezone_offset);
    }

    public function test_a_stored_eu_offset_follows_the_summer_hour(): void
    {
        $user = User::factory()->create(['timezone_offset' => 1, 'timezone_auto_dst' => true]);
        $this->assertSame(60, $user->utcOffsetMinutes(\Illuminate\Support\Carbon::parse('2027-01-15 12:00', 'UTC')));
        $this->assertSame(120, $user->utcOffsetMinutes(\Illuminate\Support\Carbon::parse('2027-07-15 12:00', 'UTC')));

        // A fixed offset without auto DST stays one hour behind in summer: what the old hub accounts (0, false) had.
        $fixed = User::factory()->create(['timezone_offset' => 1, 'timezone_auto_dst' => false]);
        $this->assertSame(60, $fixed->utcOffsetMinutes(\Illuminate\Support\Carbon::parse('2027-07-15 12:00', 'UTC')));
    }

    // ---- 2: no stacked dialogs ------------------------------------------------------------------

    private function evening(bool $sessions): User
    {
        $this->travelTo(\Carbon\CarbonImmutable::parse('2026-11-11 20:00', 'Europe/Zurich'));
        $user = User::factory()->create(['timezone_offset' => 1, 'timezone_auto_dst' => true, 'created_at' => now()->subDays(5), 'show_time_tools' => true]);
        $user->forceFill(['show_time_tools' => false, 'nudge_times' => array_fill_keys(\App\Services\Planning\EveningNudge::WEEKDAYS, '18:00')])->save();
        $category = \App\Models\EventCategory::factory()->for($user)->pomodoro()->create(['name' => 'Arbeit']);
        (new \App\Services\Planning\WeekPlanEditor)->addRepeating($user, [1, 2, 3, 4, 5], '08:00', '09:00', $category->id);
        \App\Models\Task::factory()->for($user)->create(['title' => 'Steuern', 'list' => 'tasks']);
        if ($sessions) {
            \App\Models\PomodoroSession::query()->forceCreate(['user_id' => $user->id, 'state' => \App\Planning\Session\SessionState::idle()->toArray()]);
        }

        return $user;
    }

    public function test_the_evening_prompts_wait_until_someone_works_in_sessions(): void
    {
        $listUser = $this->evening(false);
        \Livewire\Livewire::actingAs($listUser)->test(\App\Livewire\Shell\Board::class)->assertDontSee('data-reset-stage', false);

        $focusUser = $this->evening(true);
        \Livewire\Livewire::actingAs($focusUser)->test(\App\Livewire\Shell\Board::class)->assertSee('data-reset-stage="offer"', false)
            ->call('closeReset')
            ->assertDontSee('data-reset-stage', false); // skipping is the end of it: no battery question after it
    }

    public function test_the_evening_offer_can_be_turned_off_for_good(): void
    {
        $user = $this->evening(true);
        \Livewire\Livewire::actingAs($user)->test(\App\Livewire\Shell\Board::class)
            ->assertSee('data-reset-never', false)
            ->call('neverOfferReset')
            ->assertSet('notice', 'Der Feierabend wird nicht mehr von selbst angeboten. Zeiten setzt du in den Einstellungen.');
        $this->assertSame([], $user->fresh()->nudge_times);

        $this->travel(1)->days();
        \Livewire\Livewire::actingAs($user->fresh())->test(\App\Livewire\Shell\Board::class)->assertDontSee('data-reset-stage', false);
    }

    public function test_the_introduction_never_covers_the_settings_and_the_first_run_stays_away_once_skipped(): void
    {
        $user = User::factory()->create(['shell_tour_seen_at' => null]);
        $this->assertTrue($user->needsShellTour());

        $this->actingAs($user)->get('/board/settings')->assertOk()->assertDontSee('data-tour', false);
        \Livewire\Livewire::withQueryParams([])->actingAs($user)->test(\App\Livewire\Shell\Tour::class)->assertSet('open', true);

        \Livewire\Livewire::actingAs($user)->test(\App\Livewire\Shell\WeekFirstRun::class)->call('skip');
        $this->assertFalse(\App\Livewire\Shell\WeekFirstRun::wanted($user->fresh()));
        $this->actingAs($user->fresh())->get('/board/week/plan')->assertOk()->assertDontSee('data-week-first-run', false)->assertSee('data-first-run-again', false);

        \Livewire\Livewire::actingAs($user->fresh())->test(\App\Livewire\Shell\Week::class, ['view' => 'plan'])->call('startFirstRun')->assertSet('firstRun', true);
        $this->assertNull($user->fresh()->week_first_run_dismissed_at);
    }
}
