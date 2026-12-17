<?php

namespace App\Hub;

use App\Models\ScheduleEvent;
use App\Support\UserClock;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use NothingToDo\HubClient\Http\Controllers\SinkController;
use NothingToDo\HubClient\HubAccounts;

/**
 * The `appointments` sink (docs/family.md 6.2, link 7, the „second step“): an appointment from the Kalender becomes a
 * Termin of the week plan, where it counts for planning (docs/steps/family.md › Termine aus dem Kalender).
 *
 * - A timed appointment is a schedule_events row without category on its day (the person's time): the time line, the
 *   week plan and the day show it, and like every Termin it cuts the work time of a block it overlaps (fixed
 *   appointments win, SlotCalculator), so capacity and suggestions know it. Its buffers (travel time) count as busy:
 *   WeekPlanReader reads such a row with its footprint (ScheduleEvent::occupied*).
 * - An all-day appointment takes no hours and is not kept (a holiday is a pause day, the person's call); a delivery
 *   that turns a timed appointment into an all-day one removes the row.
 * - Stored under the link id (`schedule_events.hub_link_id`): a repeated delivery updates the same row. DELETE removes
 *   it. Read-only here: the Kalender is the truth (Week::openBlock says so and links back, WeekPlanEditor refuses
 *   changes); never reported back as a `block` (HubReporter, loop protection).
 * - The thread: source name, colours and `url` are kept and shown („↳ aus Kalender“).
 * - Only for a person connected to the hub, like the inbox sink.
 */
class AppointmentsSink extends SinkController
{
    /** An appointment without an end lasts this long. */
    public const DEFAULT_MINUTES = 60;

    protected function user(array $event): ?Model
    {
        $sub = $event['hubuser'] ?? null;

        return is_string($sub) && $sub !== '' ? HubAccounts::findBySub($sub) : null;
    }

    protected function upsert(string $linkId, array $data, Model $user, array $event): void
    {
        self::checkLinkId($linkId);

        $data = Validator::make($data, [
            'title' => ['required', 'string', 'max:200'],
            'start' => ['required', 'string', 'date'],
            'end' => ['nullable', 'string', 'date'],
            'all_day' => ['nullable', 'boolean'],
            'location' => ['nullable', 'string', 'max:200'],
            'url' => ['nullable', 'string', 'max:2000', 'regex:/^https?:\/\/\S+$/'],
            'buffer_before_minutes' => ['nullable', 'integer', 'min:0', 'max:1440'],
            'buffer_after_minutes' => ['nullable', 'integer', 'min:0', 'max:1440'],
        ], [], ['title' => 'Titel', 'start' => 'Beginn', 'end' => 'Ende'])->validate();

        $allDay = (bool) ($data['all_day'] ?? false) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $data['start']) === 1;

        DB::transaction(function () use ($user, $linkId, $data, $event, $allDay) {
            $row = ScheduleEvent::where('user_id', $user->id)->where('hub_link_id', $linkId)->lockForUpdate()->first();

            if ($allDay) {
                $row?->delete();

                return;
            }

            [$date, $start, $end] = self::localSpan($user, $data['start'], $data['end'] ?? null);
            $color = fn ($v) => is_string($v) && preg_match('/^#[0-9A-Fa-f]{6}$/', $v) ? $v : null;
            $title = Str::limit(trim($data['title']), 120, '…');

            ($row ?? new ScheduleEvent)->forceFill([
                'user_id' => $user->id,
                'category_id' => null,
                'template_id' => null,
                'title' => $title,
                'date' => $date,
                'start_time' => $start,
                'end_time' => $end,
                'buffer_before' => (int) ($data['buffer_before_minutes'] ?? 0),
                'buffer_after' => (int) ($data['buffer_after_minutes'] ?? 0),
                'is_cancelled' => false,
                'hub_link_id' => $linkId,
                'hub_source_name' => Str::limit(trim((string) ($event['hubsourcename'] ?? '')), 57) ?: null,
                'hub_source_color' => $color($event['hubsourcecolor'] ?? null),
                'hub_source_color_dark' => $color($event['hubsourcecolordark'] ?? null),
                'hub_source_url' => $data['url'] ?? null,
            ])->save();
        });
    }

    protected function delete(string $linkId, Model $user, array $event): bool
    {
        self::checkLinkId($linkId);

        return (bool) ScheduleEvent::where('user_id', $user->id)->where('hub_link_id', $linkId)->first()?->delete();
    }

    /**
     * The appointment in the person's time: its day and „HH:MM“ start and end. An end on a later day stops at 24:00 of
     * the first day (a Termin lives on one day); no end means DEFAULT_MINUTES.
     *
     * @return array{0: string, 1: string, 2: string}
     */
    private static function localSpan(Model $user, string $start, ?string $end): array
    {
        $from = CarbonImmutable::parse($start);
        $local = $from->setTimezone(UserClock::timezone($user, $from));
        $to = $end !== null ? CarbonImmutable::parse($end) : $from->addMinutes(self::DEFAULT_MINUTES);
        if ($to->lessThanOrEqualTo($from)) {
            throw ValidationException::withMessages(['end' => 'Das Ende muss nach dem Beginn liegen.']);
        }

        $toLocal = $to->setTimezone(UserClock::timezone($user, $to));
        $endTime = $toLocal->toDateString() === $local->toDateString() ? $toLocal->format('H:i') : '24:00';

        return [$local->toDateString(), $local->format('H:i'), $endTime];
    }

    /** The link id comes from the URL: a short token, never longer than the column. */
    private static function checkLinkId(string $linkId): void
    {
        if (! preg_match('/^[A-Za-z0-9._:-]{1,100}$/', $linkId)) {
            throw ValidationException::withMessages(['link' => 'Die Verknüpfungs-ID ist ungültig.']);
        }
    }
}
