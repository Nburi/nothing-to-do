<?php

namespace App\Mcp\Tools;

use App\Http\Resources\PlanningPayload;
use App\Mcp\Exceptions\McpToolExecutionException;
use App\Mcp\McpAbility;
use App\Mcp\McpTool;
use App\Models\User;
use App\Planning\Session\Phase;
use App\Planning\Session\SessionEngine;
use App\Services\FocusSession;
use App\Services\Planning\Capture;
use App\Services\Planning\SetAside;
use App\Services\Planning\TakeOut;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/** Step focus-flex: edit the plan of the running work session, as the focus screen does. */
class EditSessionPlanTool extends McpTool
{
    private const ACTIONS = ['add', 'remove', 'minutes', 'move', 'now', 'length'];

    public function name(): string
    {
        return 'edit_session_plan';
    }

    public function description(): string
    {
        return 'Edit the plan of the running work session (see get_session → plan). '
            .'add (task_id, optional minutes and position), '
            .'remove (task_id, optional reason: blocked with blocker_id or a new title, waiting with note and days 1|3|7, '
            .'not_today, too_big with an optional first-piece title, not_needed = delete; a new blocker or piece takes the freed place), '
            .'minutes (task_id, minutes 5-480), move (task_id, position among what follows the current task), '
            .'now (task_id: do it now, the current task goes back to the top), '
            .'length (free sessions only: minutes 5-600, or null for an open session counted up).';
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'action' => ['type' => 'string', 'enum' => self::ACTIONS],
                'task_id' => ['type' => 'integer'],
                'minutes' => ['type' => ['integer', 'null']],
                'position' => ['type' => 'integer', 'minimum' => 0],
                'reason' => ['type' => 'string', 'enum' => SetAside::REASONS],
                'blocker_id' => ['type' => 'integer'],
                'title' => ['type' => 'string'],
                'note' => ['type' => 'string'],
                'days' => ['type' => 'integer', 'enum' => SetAside::WAIT_DAYS],
            ],
            'required' => ['action'],
        ];
    }

    public function requiredAbility(): ?string
    {
        return McpAbility::WRITE;
    }

    public function annotations(): array
    {
        return ['readOnlyHint' => false, 'destructiveHint' => false, 'idempotentHint' => false];
    }

    public function handle(User $user, array $arguments): array
    {
        $data = Validator::make($arguments, [
            'action' => ['required', Rule::in(self::ACTIONS)],
            'task_id' => [Rule::requiredIf(fn () => ($arguments['action'] ?? null) !== 'length'), 'nullable', 'integer'],
            'minutes' => ['nullable', 'integer', 'min:'.SessionEngine::MIN_MINUTES, 'max:'.SessionEngine::MAX_TARGET_MINUTES, Rule::requiredIf(fn () => ($arguments['action'] ?? null) === 'minutes')],
            'position' => ['nullable', 'integer', 'min:0', Rule::requiredIf(fn () => ($arguments['action'] ?? null) === 'move')],
            'reason' => ['nullable', Rule::in(SetAside::REASONS)],
            'blocker_id' => ['nullable', 'integer'],
            'title' => ['nullable', 'string', 'max:'.Capture::MAX_LENGTH],
            'note' => ['nullable', 'string', 'max:'.SetAside::NOTE_MAX],
            'days' => ['nullable', 'integer'],
        ])->validate();

        $sessions = new FocusSession;
        $now = CarbonImmutable::now();
        $state = $sessions->current($user, $now);
        if ($state->phase === Phase::Idle) {
            throw new McpToolExecutionException('No work session is running. Start one with control_session (action start).');
        }

        $id = isset($data['task_id']) ? (int) $data['task_id'] : 0;
        $taken = null;
        $state = match ($data['action']) {
            'add' => $sessions->addToPlan($user, $id, $data['minutes'] ?? null, $data['position'] ?? null, $now),
            'minutes' => $sessions->setPlanMinutes($user, $id, min(SessionEngine::MAX_ITEM_MINUTES, (int) $data['minutes']), $now),
            'move' => $sessions->movePlanItem($user, $id, (int) $data['position'], $now),
            'now' => $sessions->switchTo($user, $id, $now),
            'length' => $state->isFree()
                ? $sessions->setLength($user, $data['minutes'] ?? null, $now)
                : throw new McpToolExecutionException('A pomodoro session has no length of its own. Set focus_pomodoro to false (update_settings) for free sessions.'),
            'remove' => (function () use ($user, $id, $data, $now, $sessions, &$taken) {
                $taken = (new TakeOut)->take($user, $id, $data['reason'] ?? null, array_intersect_key($data, array_flip(['blocker_id', 'title', 'note', 'days'])), $now);

                return $sessions->current($user, $now);
            })(),
        };

        $payload = PlanningPayload::sessionFor($user, $sessions, $state, $now);

        return $taken === null ? $payload : [...$payload, 'taken' => $taken];
    }
}
