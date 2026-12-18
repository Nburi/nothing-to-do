<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PlanningPayload;
use App\Http\Resources\ScheduleEventResource;
use App\Http\Resources\TaskResource;
use App\Planning\Battery;
use App\Planning\Session\Phase;
use App\Planning\Session\SessionEngine;
use App\Planning\Session\SessionState;
use App\Services\FocusSession;
use App\Services\Planning\Capacity;
use App\Services\Planning\Capture;
use App\Services\Planning\CrunchDecisions;
use App\Services\Planning\CrunchWatch;
use App\Services\Planning\DueSoon;
use App\Services\Planning\SetAside;
use App\Services\Planning\Suggestions;
use App\Services\Planning\TakeOut;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Refactor step 1.5 (API parity): the planning engines over REST, so a
 * Shortcut, a widget or an assistant can do what the app does. Every call is
 * scoped to the token's user; task ids are resolved through that user's rows
 * by the services (404 otherwise).
 */
class PlanningController extends Controller
{
    public function suggestion(Request $request, Suggestions $suggestions): JsonResponse
    {
        return response()->json(PlanningPayload::suggestion($suggestions->current($request->user())));
    }

    public function another(Request $request, Suggestions $suggestions): JsonResponse
    {
        return response()->json(PlanningPayload::suggestion($suggestions->another($request->user())));
    }

    public function battery(Request $request, Suggestions $suggestions): JsonResponse
    {
        $data = $request->validate(['battery' => ['present', 'nullable', Rule::enum(Battery::class)]]);
        $battery = $data['battery'] === null ? null : Battery::from($data['battery']);

        return response()->json(PlanningPayload::suggestion($suggestions->setBattery($request->user(), $battery)));
    }

    public function session(Request $request, FocusSession $sessions): JsonResponse
    {
        return $this->sessionResponse($request, $sessions, $sessions->current($request->user(), $now = CarbonImmutable::now()), $now);
    }

    public function sessionAction(Request $request, FocusSession $sessions, string $action): JsonResponse
    {
        $user = $request->user();
        $now = CarbonImmutable::now();

        $state = match ($action) {
            'start' => $sessions->start($user, $request->validate(['task_id' => ['sometimes', 'nullable', 'integer']])['task_id'] ?? null, $now),
            'done' => $sessions->done($user, $request->validate(['task_id' => ['required', 'integer']])['task_id'], $now),
            'pause' => $sessions->pause($user, $now),
            'resume' => $sessions->resume($user, $now),
            'stop' => $sessions->stop($user, $now),
        };

        return $this->sessionResponse($request, $sessions, $state, $now);
    }

    public function forecast(Request $request, Capacity $capacity, CrunchWatch $watch): JsonResponse
    {
        return response()->json(PlanningPayload::forecast($capacity->forecast($request->user()), $watch->state($request->user())));
    }

    public function drop(Request $request, CrunchDecisions $decisions, int $task): JsonResponse
    {
        return (new TaskResource($decisions->drop($request->user(), $task)))->response();
    }

    public function shrink(Request $request, CrunchDecisions $decisions, int $task): JsonResponse
    {
        return (new TaskResource($decisions->shrink($request->user(), $task)))->response();
    }

    /**
     * The crunch screen's "Verschieben": with `date` the hard deadline moves to that day (it has to
     * lie after the current one), without it the soft deadline moves a week on (or is dropped when
     * the hard one comes first). 422 when the task has no deadline of that kind.
     */
    public function move(Request $request, CrunchDecisions $decisions, int $task): JsonResponse
    {
        $data = $request->validate(['date' => ['sometimes', 'nullable', 'date_format:Y-m-d']]);

        try {
            $moved = isset($data['date'])
                ? $decisions->moveHard($request->user(), $task, $data['date'])
                : $decisions->moveSoft($request->user(), $task);
        } catch (ValidationException $e) {
            throw ValidationException::withMessages(['date' => array_values($e->errors())[0] ?? []]);
        }

        return (new TaskResource($moved))->response();
    }

    /**
     * The crunch screen's "Mehr Zeit": one more block of a pomodoro category within the next 14
     * days. Undo = DELETE /schedule-events/{id}.
     */
    public function moreTime(Request $request, CrunchDecisions $decisions): JsonResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'category_id' => ['required', 'integer'],
        ]);

        try {
            $event = $decisions->addTime($request->user(), $data['date'], $data['start_time'], $data['end_time'], (int) $data['category_id']);
        } catch (ValidationException $e) {
            $map = ['addDate' => 'date', 'addEnd' => 'end_time', 'addCategory' => 'category_id'];
            throw ValidationException::withMessages(collect($e->errors())->mapWithKeys(fn ($m, $k) => [$map[$k] ?? $k => $m])->all());
        }

        return (new ScheduleEventResource($event->load('category')))->response()->setStatusCode(201);
    }

    // ---- step focus-flex: the session plan --------------------------------------------------------

    /** Plan a task into the running session (at the end, or at `position` of what follows the current task). */
    public function planAdd(Request $request, FocusSession $sessions): JsonResponse
    {
        $data = $request->validate([
            'task_id' => ['required', 'integer'],
            'minutes' => ['sometimes', 'nullable', 'integer', 'min:'.SessionEngine::MIN_MINUTES, 'max:'.SessionEngine::MAX_ITEM_MINUTES],
            'position' => ['sometimes', 'nullable', 'integer', 'min:0'],
        ]);

        return $this->running($request, $sessions, fn (CarbonImmutable $now) => $sessions->addToPlan($request->user(), $data['task_id'], $data['minutes'] ?? null, $data['position'] ?? null, $now));
    }

    /** Minutes planned for a task of the plan (the current one too) and/or its position among what follows. */
    public function planUpdate(Request $request, FocusSession $sessions, int $task): JsonResponse
    {
        $data = $request->validate([
            'minutes' => ['sometimes', 'integer', 'min:'.SessionEngine::MIN_MINUTES, 'max:'.SessionEngine::MAX_ITEM_MINUTES],
            'position' => ['sometimes', 'integer', 'min:0'],
        ]);

        return $this->running($request, $sessions, function (CarbonImmutable $now) use ($request, $sessions, $task, $data) {
            $state = $sessions->current($request->user(), $now);
            if (isset($data['minutes'])) {
                $state = $sessions->setPlanMinutes($request->user(), $task, $data['minutes'], $now);
            }
            if (isset($data['position'])) {
                $state = $sessions->movePlanItem($request->user(), $task, $data['position'], $now);
            }

            return $state;
        });
    }

    /**
     * Take a task out of the plan, with an optional reason (blocked, waiting, not_today, too_big, not_needed) and
     * its detail (blocker_id or title; note and days; title of the first piece). The response carries `taken`,
     * what changed, for an undo.
     */
    public function planRemove(Request $request, FocusSession $sessions, TakeOut $takeOut, int $task): JsonResponse
    {
        $data = $request->validate([
            'reason' => ['sometimes', 'nullable', Rule::in(SetAside::REASONS)],
            'blocker_id' => ['sometimes', 'nullable', 'integer'],
            'title' => ['sometimes', 'nullable', 'string', 'max:'.Capture::MAX_LENGTH],
            'note' => ['sometimes', 'nullable', 'string', 'max:'.SetAside::NOTE_MAX],
            'days' => ['sometimes', 'nullable', 'integer'],
        ]);

        $now = CarbonImmutable::now();
        if ($sessions->current($request->user(), $now)->phase === Phase::Idle) {
            return $this->noSession();
        }

        $taken = $takeOut->take($request->user(), $task, $data['reason'] ?? null, array_intersect_key($data, array_flip(['blocker_id', 'title', 'note', 'days'])), $now);

        return response()->json([...$this->sessionPayload($request, $sessions, $sessions->current($request->user(), $now), $now), 'taken' => $taken]);
    }

    /** "Jetzt machen": a planned task becomes the current one; the current one goes back to the top of the plan. */
    public function planNow(Request $request, FocusSession $sessions, int $task): JsonResponse
    {
        return $this->running($request, $sessions, fn (CarbonImmutable $now) => $sessions->switchTo($request->user(), $task, $now));
    }

    /** Free mode: the length of the work session in minutes, or null for an open session (counted up). */
    public function sessionLength(Request $request, FocusSession $sessions): JsonResponse
    {
        $data = $request->validate(['minutes' => ['present', 'nullable', 'integer', 'min:'.SessionEngine::MIN_MINUTES, 'max:'.SessionEngine::MAX_TARGET_MINUTES]]);

        $state = $sessions->current($request->user());
        if ($state->phase !== Phase::Idle && ! $state->isFree()) {
            throw ValidationException::withMessages(['minutes' => 'A pomodoro session has no length of its own; switch focus_pomodoro off (PATCH /api/me) for free sessions.']);
        }

        return $this->running($request, $sessions, fn (CarbonImmutable $now) => $sessions->setLength($request->user(), $data['minutes'], $now));
    }

    /** "Demnächst fällig": open tasks whose deadline binds in the next 14 days, overdue first, grouped by day. */
    public function dueSoon(Request $request, DueSoon $due): JsonResponse
    {
        return response()->json(['data' => PlanningPayload::dueSoon($due->for($request->user()))]);
    }

    /** Set a task aside with a reason, inside or outside a session (the session plan is not touched). */
    public function setAside(Request $request, SetAside $setAside, int $task): JsonResponse
    {
        $data = $request->validate([
            'reason' => ['required', Rule::in(SetAside::REASONS)],
            'blocker_id' => ['sometimes', 'nullable', 'integer'],
            'title' => ['sometimes', 'nullable', 'string', 'max:'.Capture::MAX_LENGTH],
            'note' => ['sometimes', 'nullable', 'string', 'max:'.SetAside::NOTE_MAX],
            'days' => ['sometimes', 'nullable', 'integer'],
        ]);

        return response()->json(['data' => $setAside->apply($request->user(), $task, $data['reason'], $data)]);
    }

    /** The task is back in the running: it waits on nothing and is not snoozed any more. */
    public function clearSetAside(Request $request, SetAside $setAside, int $task): JsonResponse
    {
        $setAside->unblock($request->user(), $task);

        return (new TaskResource($setAside->wake($request->user(), $task)))->response();
    }

    /** @param  \Closure(CarbonImmutable): SessionState  $change */
    private function running(Request $request, FocusSession $sessions, \Closure $change): JsonResponse
    {
        $now = CarbonImmutable::now();
        if ($sessions->current($request->user(), $now)->phase === Phase::Idle) {
            return $this->noSession();
        }

        return $this->sessionResponse($request, $sessions, $change($now), $now);
    }

    private function noSession(): JsonResponse
    {
        return response()->json(['message' => 'No work session is running. Start one with POST /api/session/start.'], 409);
    }

    private function sessionPayload(Request $request, FocusSession $sessions, SessionState $state, CarbonImmutable $now): array
    {
        return PlanningPayload::sessionFor($request->user(), $sessions, $state, $now);
    }

    private function sessionResponse(Request $request, FocusSession $sessions, SessionState $state, CarbonImmutable $now): JsonResponse
    {
        return response()->json($this->sessionPayload($request, $sessions, $state, $now));
    }
}
