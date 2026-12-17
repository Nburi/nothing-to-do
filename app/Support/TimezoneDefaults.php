<?php

namespace App\Support;

use App\Models\User;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Http\Request;
use Throwable;

/**
 * Hub family run (2026-12-17): new accounts got `timezone_offset = 0`, so appointments from the Kalender showed an hour
 * early. A new account takes the browser's zone (the `tz` cookie, set on the guest pages from
 * Intl.DateTimeFormat().resolvedOptions().timeZone) or, without one, the app's default zone (Europe/Zurich).
 *
 * The account stores a standard offset in whole hours plus `timezone_auto_dst` (User::utcOffsetMinutes adds the
 * European summer hour), so a zone becomes: its winter offset, and auto DST when its offset changes over the year.
 */
final class TimezoneDefaults
{
    public const COOKIE = 'tz';

    /** @return array{timezone_offset: int, timezone_auto_dst: bool} */
    public static function forZone(string $zone): array
    {
        $tz = new DateTimeZone($zone);
        $year = (int) date('Y');
        $jan = $tz->getOffset(new DateTimeImmutable("{$year}-01-15 12:00", $tz));
        $jul = $tz->getOffset(new DateTimeImmutable("{$year}-07-15 12:00", $tz));

        return [
            'timezone_offset' => (int) round(min($jan, $jul) / 3600),
            'timezone_auto_dst' => $jan !== $jul,
        ];
    }

    /** @return array{timezone_offset: int, timezone_auto_dst: bool} the browser's zone from the request, else the default */
    public static function fromRequest(?Request $request): array
    {
        $zone = $request?->cookie(self::COOKIE);
        if (is_string($zone) && in_array($zone, DateTimeZone::listIdentifiers(), true)) {
            try {
                return self::forZone($zone);
            } catch (Throwable) {
                // fall through to the default
            }
        }

        return self::forZone((string) config('app.default_user_timezone', 'Europe/Zurich'));
    }

    /**
     * An account the hub just created (HubAccounts::signIn) still has the column defaults: give it the zone. Called
     * from the Login event; anything already set (a registration with the browser's fields) is left alone.
     */
    public static function applyToNewAccount(User $user, ?Request $request): void
    {
        if (! $user->wasRecentlyCreated || (int) $user->timezone_offset !== 0 || $user->timezone_auto_dst) {
            return;
        }

        $user->forceFill(self::fromRequest($request))->save();
    }
}
