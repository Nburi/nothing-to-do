<?php

namespace App\Services\Planning;

use App\Support\Dates;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * A date as the planning copy says it. Round 2 (Niels, 2026-12-18: "better with a week day, if it's in the next
 * 7 days, else a date"): heute / morgen / the weekday within the next seven days / otherwise the date with its short
 * weekday ("Di 29.12."). Seven days on is the same weekday as today, so from there on the date says which one.
 *
 * - for(): the long weekday ("Samstag"), in sentences and headings.
 * - short(): the short weekday ("Sa"), on cards and chips: „muss bis Sa“.
 * - dated(): always the date ("Sa 19.12."), for text that is stored and read later (the hub keeps it).
 */
final class DayLabel
{
    public static function for(string $date, CarbonImmutable $now): string
    {
        return self::label($date, $now, 'dddd');
    }

    public static function short(CarbonInterface|string $date, CarbonImmutable $now): string
    {
        return self::label($date instanceof CarbonInterface ? $date->toDateString() : $date, $now, 'dd');
    }

    /**
     * A day heading in a list that writes the date beside it („Sonntag · 27.12.“): heute, morgen or the weekday,
     * never the date, so every heading reads the same way (persona Markus, round 2).
     */
    public static function heading(string $date, CarbonImmutable $now): string
    {
        $label = self::for($date, $now);

        return str_ends_with($label, Dates::short(CarbonImmutable::parse($date)))
            ? CarbonImmutable::parse($date)->locale(app()->getLocale())->isoFormat('dddd')
            : $label;
    }

    public static function dated(CarbonInterface|string $date): string
    {
        $day = $date instanceof CarbonInterface ? CarbonImmutable::parse($date->toDateString()) : CarbonImmutable::parse($date);

        return $day->locale(app()->getLocale())->isoFormat('dd').' '.Dates::short($day);
    }

    private static function label(string $date, CarbonImmutable $now, string $weekday): string
    {
        $day = CarbonImmutable::parse($date, $now->getTimezone());
        $days = (int) CarbonImmutable::parse($now->toDateString(), $now->getTimezone())->diffInDays($day, false);

        return match (true) {
            $days <= 0 => __('pick.day.today'),
            $days === 1 => __('pick.day.tomorrow'),
            $days <= 6 => $day->locale(app()->getLocale())->isoFormat($weekday),
            default => self::dated($day),
        };
    }
}
