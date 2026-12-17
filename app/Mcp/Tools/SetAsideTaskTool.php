<?php

namespace App\Mcp\Tools;

use App\Http\Resources\TaskResource;
use App\Mcp\McpAbility;
use App\Mcp\McpTool;
use App\Models\User;
use App\Services\Planning\Capture;
use App\Services\Planning\SetAside;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Step focus-flex: set a task aside with a reason, so the suggestion engine does not offer it too soon, or
 * bring it back (clear). The same reasons as taking a task out of a work session.
 */
class SetAsideTaskTool extends McpTool
{
    public function name(): string
    {
        return 'set_aside_task';
    }

    public function description(): string
    {
        return 'Set a task aside so it is not suggested for now. reason: blocked (blocker_id of an open task, or title for a new to-do; '
            .'the blocker is suggested first and carries the task\'s deadline; two tasks can never wait on each other), '
            .'waiting (note: on whom or what, days: 1|3|7 until it is suggested again), not_today (until tomorrow), '
            .'too_big (optional title of a first small piece: a new quick to-do the task waits on), not_needed (deletes it, soft). '
            .'reason clear: the task waits on nothing and is not snoozed any more.';
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'task_id' => ['type' => 'integer'],
                'reason' => ['type' => 'string', 'enum' => [...SetAside::REASONS, 'clear']],
                'blocker_id' => ['type' => 'integer'],
                'title' => ['type' => 'string'],
                'note' => ['type' => 'string'],
                'days' => ['type' => 'integer', 'enum' => SetAside::WAIT_DAYS],
            ],
            'required' => ['task_id', 'reason'],
        ];
    }

    public function requiredAbility(): ?string
    {
        return McpAbility::WRITE;
    }

    public function annotations(): array
    {
        return ['readOnlyHint' => false, 'destructiveHint' => true, 'idempotentHint' => false];
    }

    public function handle(User $user, array $arguments): array
    {
        $data = Validator::make($arguments, [
            'task_id' => ['required', 'integer'],
            'reason' => ['required', Rule::in([...SetAside::REASONS, 'clear'])],
            'blocker_id' => ['nullable', 'integer'],
            'title' => ['nullable', 'string', 'max:'.Capture::MAX_LENGTH],
            'note' => ['nullable', 'string', 'max:'.SetAside::NOTE_MAX],
            'days' => ['nullable', 'integer'],
        ])->validate();

        $setAside = new SetAside;
        if ($data['reason'] === 'clear') {
            $setAside->unblock($user, (int) $data['task_id']);

            return ['task' => (new TaskResource($setAside->wake($user, (int) $data['task_id'])))->resolve()];
        }

        return $setAside->apply($user, (int) $data['task_id'], $data['reason'], $data);
    }
}
