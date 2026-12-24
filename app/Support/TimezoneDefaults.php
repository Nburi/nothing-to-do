<?php

namespace App\Support;

use App\Models\User;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Http\Request;
use Throwable;

/**
 * Hub family run (2026-12-17): new accounts got `timezone_offset = 0`, so appointments from the Kalender showed an hour
 * early. A new account takes the browser's zone (the `tz` cookie, set on every page from
 * Intl.DateTimeFormat().resolvedOptions().timeZone) or, without one, the app's default zone (Europe/Zurich).
 *
 * Round 2 (2026-12-18, Niels: "timezone settings: yes"): the account stores the IANA zone name in `users.timezone`.
 * Every time computation uses it when it is set (User::utcOffsetMinutes, UserClock), so the summer hour is always
 * right, wherever the person lives. `timezone_offset` and `timezone_auto_dst` stay for the old settings, the API and
 * MCP: they are derived from the zone (its winter offset, and auto DST when its offset changes over the year).
 */
final class TimezoneDefaults
{
    public const COOKIE = 'tz';

    /** @var array<string, true>|null */
    private static ?array $identifiers = null;

    public static function isValid(mixed $zone): bool
    {
        if (! is_string($zone) || $zone === '') {
            return false;
        }

        self::$identifiers ??= array_fill_keys(DateTimeZone::listIdentifiers(), true);

        return isset(self::$identifiers[$zone]);
    }

    /** @return array{timezone: string, timezone_offset: float, timezone_auto_dst: bool} */
    public static function forZone(string $zone): array
    {
        $tz = new DateTimeZone($zone);
        $year = (int) date('Y');
        $jan = $tz->getOffset(new DateTimeImmutable("{$year}-01-15 12:00", $tz));
        $jul = $tz->getOffset(new DateTimeImmutable("{$year}-07-15 12:00", $tz));

        return [
            'timezone' => $zone,
            // Decimal column: half and quarter hours (India +5.5, Nepal +5.75) stay exact.
            'timezone_offset' => round(min($jan, $jul) / 3600, 2),
            'timezone_auto_dst' => $jan !== $jul,
        ];
    }

    /** The browser's zone from the `tz` cookie, or null when the request has none (or a made-up one). */
    public static function browserZone(?Request $request): ?string
    {
        $zone = $request?->cookie(self::COOKIE);

        return self::isValid($zone) ? $zone : null;
    }

    /** @return array{timezone: string, timezone_offset: float, timezone_auto_dst: bool} the browser's zone, else the default */
    public static function fromRequest(?Request $request): array
    {
        $zone = self::browserZone($request);
        if ($zone !== null) {
            try {
                return self::forZone($zone);
            } catch (Throwable) {
                // fall through to the default
            }
        }

        return self::forZone(self::defaultZone());
    }

    public static function defaultZone(): string
    {
        $zone = config('app.default_user_timezone', 'Europe/Zurich');

        return self::isValid($zone) ? $zone : 'Europe/Zurich';
    }

    /**
     * An account the hub just created (HubAccounts::signIn) still has the column defaults: give it the zone. Called
     * from the Login event; anything already set (a registration with the browser's fields) is left alone.
     */
    public static function applyToNewAccount(User $user, ?Request $request): void
    {
        if (! $user->wasRecentlyCreated || $user->timezone !== null
            || (float) $user->timezone_offset !== 0.0 || $user->timezone_auto_dst) {
            return;
        }

        $user->forceFill(self::fromRequest($request))->save();
    }

    /** The offset of `$zone` at `$at` in minutes (summer hour included). */
    public static function offsetMinutes(string $zone, ?DateTimeImmutable $at = null): int
    {
        $at ??= new DateTimeImmutable('now');

        return intdiv((new DateTimeZone($zone))->getOffset($at), 60);
    }

    /** "UTC+01:00", "UTC−05:00", "UTC+05:30" (minus sign, not hyphen). */
    public static function formatOffset(int $minutes): string
    {
        return sprintf('UTC%s%02d:%02d', $minutes < 0 ? '−' : '+', intdiv(abs($minutes), 60), abs($minutes) % 60);
    }

    /** "Zurich (Europa)", "New York (Amerika)", "UTC": the city part of the name, its region in the app's language. */
    public static function label(string $zone): string
    {
        if (! str_contains($zone, '/')) {
            return $zone;
        }

        $region = strstr($zone, '/', true);
        $city = str_replace('_', ' ', substr($zone, strrpos($zone, '/') + 1));
        $key = 'timezone.regions.'.$region;
        $regionLabel = __($key);

        return $city.' ('.($regionLabel === $key ? $region : $regionLabel).')';
    }

    /**
     * The zones for a picker, grouped by region in the order people look for them.
     *
     * @return array<string, list<string>>
     */
    public static function grouped(): array
    {
        $groups = [];
        foreach (DateTimeZone::listIdentifiers() as $zone) {
            $region = str_contains($zone, '/') ? strstr($zone, '/', true) : 'UTC';
            $groups[$region][] = $zone;
        }

        $order = ['Europe', 'America', 'Asia', 'Africa', 'Australia', 'Pacific', 'Atlantic', 'Indian', 'Antarctica', 'Arctic', 'UTC'];
        $rank = fn (string $region): int => ($i = array_search($region, $order, true)) === false ? 99 : $i;
        uksort($groups, fn ($a, $b) => $rank($a) <=> $rank($b));

        return $groups;
    }
}
