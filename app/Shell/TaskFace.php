<?php

namespace App\Shell;

use App\Models\Task;
use App\Services\Planning\DayLabel;
use App\Support\Dates;
use App\Support\UserClock;
use Carbon\CarbonInterface;
use Illuminate\Support\Str;

/**
 * How a task reads on a card, row or pile in the new shell: area, size and dates as short
 * German (or English) labels. One place, so Werkbank and Stapel say the same thing (F12).
 */
final class TaskFace
{
    /** Area colours are stored with the week plan's colour names; they map onto theme tokens. */
    private const AREA_TOKENS = [
        'overprint' => 'var(--t-area-1)',
        'forest' => 'var(--t-area-2)',
        'contour' => 'var(--t-area-3)',
        'signal' => 'var(--t-bad)',
        'ink' => 'var(--t-faint)',
    ];

    public static function areaColor(?string $color): string
    {
        return self::AREA_TOKENS[$color] ?? 'var(--t-faint)';
    }

    public static function size(Task $task): string
    {
        return __('shell.sizes.'.$task->effectiveSize()->value);
    }

    public static function hard(Task $task): ?string
    {
        return $task->hard_deadline ? __('shell.hard', ['date' => self::date($task->hard_deadline, $task)]) : null;
    }

    public static function soft(Task $task): ?string
    {
        return $task->soft_deadline ? __('shell.soft', ['date' => self::date($task->soft_deadline, $task)]) : null;
    }

    /** "Schule · Short · muss bis 12.11." */
    public static function meta(Task $task): string
    {
        $parts = [];

        // An unsorted Inbox item has no size yet, but a date set on it shows (persona review: a set „Muss bis“
        // was nowhere to be seen on the card).
        if ($task->list !== 'inbox' && $task->list !== Task::LATER) {
            $parts[] = self::size($task);
        }
        if ($hard = self::hard($task)) {
            $parts[] = $hard;
        } elseif ($soft = self::soft($task)) {
            $parts[] = $soft;
        }

        return implode(' · ', $parts);
    }

    /**
     * Step focus-flex: why the engine leaves this task out for now, as a quiet line on its row, or null.
     * "wartet auf „…“" while the task it waits on is open; "ruht bis Fr" / "wartet auf Anna · bis Fr" while snoozed.
     */
    public static function aside(Task $task): ?string
    {
        if ($task->waits_on_id !== null) {
            $on = $task->waitsOn;
            if ($on !== null && ! $on->is_completed) {
                return __('focus.row.waits_on', ['title' => Str::limit($on->title, 40)]);
            }
        }

        if ($task->snoozed_until !== null && $task->user !== null) {
            $now = UserClock::now($task->user);
            if ($task->isSnoozed($now->toDateString())) {
                $day = DayLabel::for($task->snoozed_until->toDateString(), $now);

                return $task->waiting_for
                    ? __('focus.row.waiting_for', ['note' => Str::limit($task->waiting_for, 40), 'day' => $day])
                    : __('focus.row.snoozed', ['day' => $day]);
            }
        }

        return null;
    }

    /** Round 2 (Niels 2026-12-18): „muss bis Sa“ within the next seven days, „muss bis Di 29.12.“ after (DayLabel). */
    private static function date(CarbonInterface $date, Task $task): string
    {
        $user = auth()->user() ?? ($task->relationLoaded('user') ? $task->user : null);

        return $user instanceof \App\Models\User ? DayLabel::short($date, UserClock::now($user)) : DayLabel::dated($date);
    }
}
