<?php

namespace App\Mcp\Tools;

use App\Http\Resources\PlanningPayload;
use App\Mcp\McpTool;
use App\Models\User;
use App\Services\Planning\DueSoon;

/** Step focus-flex: "Demnächst fällig", the open tasks whose deadline binds in the next 14 days. */
class GetDueSoonTool extends McpTool
{
    public function name(): string
    {
        return 'get_due_soon';
    }

    public function description(): string
    {
        return 'Open tasks (Inbox, To-dos, Tasks) whose deadline binds in the next 14 days, overdue first, grouped by day. '
            .'hard = a hard deadline ("muss bis"), else a soft one ("wäre schön bis"). Later items are not listed.';
    }

    public function inputSchema(): array
    {
        return ['type' => 'object', 'properties' => (object) []];
    }

    public function annotations(): array
    {
        return ['readOnlyHint' => true, 'idempotentHint' => true];
    }

    public function handle(User $user, array $arguments): array
    {
        return ['days' => PlanningPayload::dueSoon((new DueSoon)->for($user))];
    }
}
