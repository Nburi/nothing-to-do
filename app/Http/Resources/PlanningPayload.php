<?php

namespace App\Http\Resources;

use App\Models\User;
use App\Planning\Crunch\AlertState;
use App\Planning\Crunch\Forecast;
use App\Planning\DayLoad;
use App\Planning\Session\Phase;
use App\Planning\Session\SessionState;
use App\Services\FocusSession;
use App\Services\Planning\SessionPlan;
use App\Services\Planning\Suggestion;
use Carbon\CarbonImmutable;

/**
 * JSON shapes of the refactor's planning engines, shared by the REST API and
 * the MCP tools (step 1.5, API parity). Instants are ISO 8601, dates Y-m-d.
 */
final class PlanningPayload
{
    public static function suggestion(Suggestion $s): array
    {
        return [
            'status' => $s->status->value,
            'battery' => $s->battery->value,
            'task' => $s->task === null ? null : (new TaskResource($s->task))->resolve(),
            'start_with' => $s->startWith,
            'why' => $s->why,
            'reason' => $s->pick?->reason->value,
            'minutes' => $s->pick?->minutes,
            'shrunk' => $s->pick?->shrunk ?? false,
            'deadline' => $s->pick?->deadline,
            'deadline_is_hard' => $s->pick?->deadlineIsHard ?? false,
            'start_by' => $s->pick?->startBy,
            'category_id' => $s->categoryId,
            'next_block_at' => $s->nextBlockAt?->toIso8601String(),
            'alternatives' => $s->alternatives,
        ];
    }

    /**
     * Step focus-flex adds the work session around the pomodoros: its mode (pomodoro | free), the time worked,
     * the time to its end (free mode; negative = overtime, null = open) and its plan. In free mode there is no
     * phase end, so `remaining_seconds` is 0 and `ends_at` is the end of the session, if it has one.
     *
     * @param  array{worked?: int, to_end?: ?int, work_left?: ?int}  $clock  FocusSession::clock()
     */
    public static function session(SessionState $state, int $remainingSeconds, CarbonImmutable $now, ?SessionPlan $plan = null, array $clock = []): array
    {
        $free = $state->isFree() && $state->phase !== Phase::Idle;
        $toEnd = $clock['to_end'] ?? null;

        return [
            'phase' => $state->phase->value,
            'task_id' => $state->taskId,
            'paused' => $state->isPaused(),
            'remaining_seconds' => $remainingSeconds,
            'ends_at' => match (true) {
                $free => $toEnd !== null && ! $state->isPaused() ? $now->addSeconds($toEnd)->toIso8601String() : null,
                $state->phase->isTimed() && ! $state->isPaused() => $now->addSeconds($remainingSeconds)->toIso8601String(),
                default => null,
            },
            'sessions_today' => $state->sessionsToday,
            'done_task_ids' => $state->doneTaskIds,
            'mode' => $state->phase === Phase::Idle ? null : $state->mode,
            'started_at' => $state->startedAt === null ? null : CarbonImmutable::createFromTimestamp($state->startedAt)->toIso8601String(),
            'worked_seconds' => $clock['worked'] ?? null,
            'seconds_to_end' => $toEnd,
            'length_minutes' => $state->targetMinutes,
            'block_ends_at' => $state->blockEndsAt === null ? null : CarbonImmutable::createFromTimestamp($state->blockEndsAt)->toIso8601String(),
            'plan' => $plan?->toArray(),
        ];
    }

    /** The whole session payload for a user (REST and MCP read it the same way). */
    public static function sessionFor(User $user, FocusSession $sessions, SessionState $state, CarbonImmutable $now): array
    {
        return self::session($state, $sessions->remainingSeconds($user, $now), $now, $sessions->plan($user, $state, $now), $sessions->clock($user, $state, $now));
    }

    /** Step focus-flex, "Demnächst fällig": DueSoon::for() as plain data. */
    public static function dueSoon(array $groups): array
    {
        return array_map(fn (array $g) => [
            'date' => $g['overdue'] ? null : $g['key'],
            'overdue' => $g['overdue'],
            'label' => $g['label'],
            'tasks' => $g['tasks']->map(fn (array $r) => [
                'id' => $r['task']->id,
                'title' => $r['task']->title,
                'list' => $r['task']->list,
                'deadline' => $r['date'],
                'hard' => $r['hard'],
            ])->values()->all(),
        ], $groups);
    }

    public static function forecast(Forecast $forecast, AlertState $alert): array
    {
        return [
            'level' => $forecast->level()?->value,
            'crunch_date' => $forecast->crunchDate(),
            'missing_minutes' => $forecast->missingMinutes(),
            'slack_minutes' => $forecast->slackMinutes,
            'slip_first' => $forecast->slipFirst(),
            'late_task_ids' => [...$forecast->hardLateTaskIds, ...$forecast->softLateTaskIds],
            'warning' => [
                'active' => $alert->active,
                'level' => $alert->level?->value,
                'crunch_date' => $alert->crunchDate,
                'missing_minutes' => $alert->missingMinutes,
            ],
            'days' => array_map(fn (DayLoad $d) => [
                'date' => $d->date,
                'capacity_sessions' => $d->capacitySessions,
                'capacity_minutes' => $d->capacityMinutes,
                'load_minutes' => $d->loadMinutes,
                'overloaded' => $d->overloaded,
            ], $forecast->days),
        ];
    }
}
