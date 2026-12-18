<?php

namespace Tests\Feature\Refactor;

use App\Livewire\Shell\TimezoneSettings;
use App\Livewire\Shell\ZoneCheck;
use App\Models\User;
use App\Support\UserClock;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Round 2 (2026-12-18), Niels: "Timezones: yes", "timezone settings: yes". The account keeps an IANA zone; every
 * time computation uses it; accounts without one behave as before; old +00:00 accounts get a one-time hint.
 */
class TimezoneTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    private function offsetAt(User $user, string $utc): int
    {
        return $user->utcOffsetMinutes(Carbon::parse($utc, 'UTC'));
    }

    // ---- the zone and its summer hour ----------------------------------------------------------

    public function test_europe_switches_on_the_last_sunday_of_march_and_of_october(): void
    {
        $user = User::factory()->create(['timezone' => 'Europe/Zurich']);

        // 29 March 2026: 02:00 local becomes 03:00 at 01:00 UTC.
        $this->assertSame(60, $this->offsetAt($user, '2026-03-29 00:59:59'));
        $this->assertSame(120, $this->offsetAt($user, '2026-03-29 01:00:00'));
        // 25 October 2026: 03:00 local becomes 02:00 at 01:00 UTC.
        $this->assertSame(120, $this->offsetAt($user, '2026-10-25 00:59:59'));
        $this->assertSame(60, $this->offsetAt($user, '2026-10-25 01:00:00'));
        // 2027: 28 March and 31 October.
        $this->assertSame(120, $this->offsetAt($user, '2027-03-28 01:00:00'));
        $this->assertSame(60, $this->offsetAt($user, '2027-10-31 01:00:00'));

        $this->assertSame('Europe/Zurich', UserClock::timezone($user));
        $this->assertSame('03:30', UserClock::now($user, CarbonImmutable::parse('2026-03-29 01:30', 'UTC'))->format('H:i'));
        $this->assertSame('02:30', UserClock::now($user, CarbonImmutable::parse('2026-10-25 01:30', 'UTC'))->format('H:i'));
    }

    public function test_a_zone_outside_europe_keeps_its_own_dates_and_half_hours(): void
    {
        $newYork = User::factory()->create(['timezone' => 'America/New_York']);
        // The US switches two weeks before Europe (14 March 2027, 07:00 UTC). The old "auto DST" followed Europe.
        $this->assertSame(-300, $this->offsetAt($newYork, '2027-03-14 06:59:59'));
        $this->assertSame(-240, $this->offsetAt($newYork, '2027-03-14 07:00:00'));
        $this->assertSame(-240, $this->offsetAt($newYork, '2027-03-21 12:00:00'));
        $this->assertSame('America/New_York', UserClock::timezone($newYork));

        $kolkata = User::factory()->create(['timezone' => 'Asia/Kolkata']);
        $this->assertSame(330, $this->offsetAt($kolkata, '2026-07-01 12:00:00'));
        $this->assertSame(5.5, $kolkata->fresh()->timezoneOffsetHours());

        $sydney = User::factory()->create(['timezone' => 'Australia/Sydney']);
        $this->assertSame(660, $this->offsetAt($sydney, '2026-12-18 12:00:00'), 'southern summer');
        $this->assertSame(600, $this->offsetAt($sydney, '2026-07-01 12:00:00'));
    }

    public function test_an_account_without_a_zone_behaves_as_before(): void
    {
        $utc = User::factory()->create(['timezone_offset' => 0, 'timezone_auto_dst' => false]);
        $this->assertNull($utc->timezone);
        $this->assertSame(0, $this->offsetAt($utc, '2026-07-01 12:00:00'));
        $this->assertSame('+00:00', UserClock::timezone($utc, CarbonImmutable::parse('2026-07-01 12:00', 'UTC')));

        $zurichByOffset = User::factory()->create(['timezone_offset' => 1, 'timezone_auto_dst' => true]);
        $this->assertSame(60, $this->offsetAt($zurichByOffset, '2026-03-29 00:59:59'));
        $this->assertSame(120, $this->offsetAt($zurichByOffset, '2026-03-29 01:00:00'));
        $this->assertSame('Europe/Zurich', UserClock::timezone($zurichByOffset));

        $fixed = User::factory()->create(['timezone_offset' => -5, 'timezone_auto_dst' => false]);
        $this->assertSame(-300, $this->offsetAt($fixed, '2026-07-01 12:00:00'));
        $this->assertSame('-05:00', UserClock::timezone($fixed, CarbonImmutable::parse('2026-07-01 12:00', 'UTC')));
    }

    public function test_the_zone_and_the_old_fields_never_disagree(): void
    {
        $user = User::factory()->create(['timezone_offset' => 0, 'timezone_auto_dst' => false]);

        $user->forceFill(['timezone' => 'America/New_York'])->save();
        $this->assertSame([-5.0, true], [$user->fresh()->timezoneOffsetHours(), (bool) $user->fresh()->timezone_auto_dst]);

        // The old settings, the API or MCP set a fixed offset: that wins, the zone goes.
        $user->fresh()->update(['timezone_offset' => 2]);
        $this->assertNull($user->fresh()->timezone);
        $this->assertSame(2.0, $user->fresh()->timezoneOffsetHours());

        // A made-up zone is never stored.
        $user->fresh()->forceFill(['timezone' => 'Mars/Olympus'])->save();
        $this->assertNull($user->fresh()->timezone);
    }

    public function test_appointments_from_the_kalender_move_with_the_zone_and_own_termine_stay(): void
    {
        $user = User::factory()->create(['timezone_offset' => 0, 'timezone_auto_dst' => false, 'hub_sub' => 'hub-markus']);
        $event = fn (array $a) => \App\Models\ScheduleEvent::forceCreate(['user_id' => $user->id, 'title' => 'Termin'] + $a);

        // Delivered while the account was on UTC: 13:00 UTC was stored as 13:00.
        $winter = $event(['date' => '2026-12-21', 'start_time' => '13:00', 'end_time' => '14:30', 'hub_link_id' => 'lnk_w']);
        $summer = $event(['date' => '2027-07-01', 'start_time' => '08:00', 'end_time' => '09:00', 'hub_link_id' => 'lnk_s']);
        $late = $event(['date' => '2026-12-21', 'start_time' => '23:30', 'end_time' => '24:00', 'hub_link_id' => 'lnk_l']);
        $own = $event(['date' => '2026-12-21', 'start_time' => '13:00', 'end_time' => '14:00']);

        $user->forceFill(['timezone' => 'Europe/Zurich'])->save();

        $this->assertSame(['2026-12-21', '14:00', '15:30'], $this->span($winter));
        $this->assertSame(['2027-07-01', '10:00', '11:00'], $this->span($summer), 'summer: two hours');
        $this->assertSame(['2026-12-22', '00:30', '24:00'], $this->span($late), 'past midnight: the next day');
        $this->assertSame(['2026-12-21', '13:00', '14:00'], $this->span($own), 'a Termin the person typed is wall time');

        // And back again, exactly.
        $user->fresh()->update(['timezone_offset' => 0, 'timezone_auto_dst' => false]);
        $this->assertSame(['2026-12-21', '13:00', '14:30'], $this->span($winter));
        $this->assertSame(['2027-07-01', '08:00', '09:00'], $this->span($summer));
    }

    /** @return array{0: string, 1: string, 2: string} */
    private function span(\App\Models\ScheduleEvent $event): array
    {
        $event->refresh();

        return [$event->date->format('Y-m-d'), substr((string) $event->start_time, 0, 5), substr((string) $event->end_time, 0, 5)];
    }

    // ---- the settings card ------------------------------------------------------------------------

    public function test_the_settings_card_saves_a_zone_and_offers_the_device(): void
    {
        $user = User::factory()->create(['timezone_offset' => 0, 'timezone_auto_dst' => false]);
        $this->actingAs($user)->get('/board/settings')->assertOk()->assertSee('data-timezone-settings', false)->assertSee('Zeitzone');

        Livewire::withCookie('tz', 'Europe/Zurich')->actingAs($user)->test(TimezoneSettings::class)
            ->assertSee('Wie dein Gerät: Zurich (Europa)')
            ->call('useDevice')
            ->assertDispatched('timezone-saved') // the card stops waiting (else: "Nicht gespeichert" after 10 s)
            ->assertSet('saved', true)
            ->assertSee('Zurich (Europa)')
            ->assertDontSee('Wie dein Gerät');
        $this->assertSame('Europe/Zurich', $user->fresh()->timezone);
        $this->assertNotNull($user->fresh()->timezone_checked_at, 'the hint is answered by a choice in the settings too');

        Livewire::actingAs($user->fresh())->test(TimezoneSettings::class)
            ->set('zone', 'Asia/Tokyo')
            ->assertSet('saved', true)
            ->set('zone', 'Mars/Olympus')
            ->assertHasErrors('zone')
            ->assertSet('zone', 'Asia/Tokyo');
        $this->assertSame('Asia/Tokyo', $user->fresh()->timezone);
    }

    // ---- the one-time hint ------------------------------------------------------------------------

    private function oldAccount(): User
    {
        return User::factory()->create(['timezone_offset' => 0, 'timezone_auto_dst' => false, 'shell_tour_seen_at' => now()]);
    }

    public function test_an_old_utc_account_sees_the_hint_once_and_fixes_it_with_one_tap(): void
    {
        Carbon::setTestNow('2026-12-18 13:00:00');
        $user = $this->oldAccount();

        Livewire::withCookie('tz', 'Europe/Zurich')->actingAs($user)->test(ZoneCheck::class)
            ->assertSet('open', true)
            ->assertSee('Stimmt deine Zeitzone?')
            ->assertSee('Dein Konto rechnet mit UTC, dort ist es jetzt 13:00. Dein Gerät ist auf Zurich (Europa) gestellt, dort ist es 14:00.')
            ->call('accept')
            ->assertSet('open', false)
            ->assertRedirect();

        $user->refresh();
        $this->assertSame('Europe/Zurich', $user->timezone);
        $this->assertSame([1.0, true], [$user->timezoneOffsetHours(), (bool) $user->timezone_auto_dst]);
        $this->assertNotNull($user->timezone_checked_at);
        $this->assertFalse(ZoneCheck::wanted($user, 'Europe/Zurich'), 'never again');
    }

    public function test_dismissing_keeps_the_offset_and_never_asks_again(): void
    {
        $user = $this->oldAccount();

        Livewire::withCookie('tz', 'Europe/Zurich')->actingAs($user)->test(ZoneCheck::class)
            ->call('dismiss')
            ->assertSet('open', false);

        $user->refresh();
        $this->assertNull($user->timezone);
        $this->assertSame(0.0, $user->timezoneOffsetHours());
        $this->assertNotNull($user->timezone_checked_at);
        Livewire::withCookie('tz', 'Europe/Zurich')->actingAs($user)->test(ZoneCheck::class)->assertSet('open', false);
    }

    public function test_the_hint_only_asks_who_it_concerns_and_never_with_the_introduction(): void
    {
        $this->assertTrue(ZoneCheck::wanted($this->oldAccount(), 'Europe/Zurich'));
        $this->assertFalse(ZoneCheck::wanted($this->oldAccount(), null), 'no device zone known');
        $this->assertFalse(ZoneCheck::wanted($this->oldAccount(), 'UTC'), 'the device is on UTC too');
        $this->assertTrue(ZoneCheck::wanted($this->oldAccount(), 'Europe/London'), 'London has a summer hour');

        $fresh = User::factory()->create(['timezone_offset' => 0, 'timezone_auto_dst' => false, 'shell_tour_seen_at' => null]);
        $this->assertFalse(ZoneCheck::wanted($fresh, 'Europe/Zurich'), 'the first sign-in shows only the introduction');

        $configured = User::factory()->create(['timezone_offset' => 1, 'timezone_auto_dst' => true, 'shell_tour_seen_at' => now()]);
        $this->assertFalse(ZoneCheck::wanted($configured, 'Europe/Zurich'), 'only accounts still at +00:00');

        $user = $this->oldAccount();
        $this->actingAs($user)->withUnencryptedCookie('tz', 'Europe/Zurich')->get('/board')->assertOk()->assertSee('data-zone-check', false);
        $this->actingAs($user)->withUnencryptedCookie('tz', 'Europe/Zurich')->get('/board?tour=1')->assertOk()->assertDontSee('data-zone-check', false);
    }
}
