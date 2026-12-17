<?php

namespace App\Services\Planning;

use App\Models\Task;
use App\Models\User;
use App\Planning\Session\Phase;
use App\Services\FocusSession;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

/**
 * Taking a task out of the running work session's plan (step focus-flex), the same for the focus screen, the
 * REST API and MCP: the optional reason (SetAside), the plan edit (FocusSession), and what frees the task takes
 * its place — a new blocker, a first piece, or the open blocker picked from the lists — so what comes first is
 * right there. Returns everything "Rückgängig" needs.
 */
final class TakeOut
{
    public function __construct(
        private readonly FocusSession $sessions = new FocusSession,
        private readonly SetAside $setAside = new SetAside,
    ) {}

    /**
     * @param  array<string, mixed>  $detail  blocker_id | title | note | days
     * @return array{task: int, title: string, index: ?int, current: bool, minutes: ?int, record: ?array, added: ?int, ended: bool}
     *
     * @throws ValidationException a reason with missing or wrong detail: nothing changed
     */
    public function take(User $user, int $taskId, ?string $reason = null, array $detail = [], ?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();
        $state = $this->sessions->current($user, $now);
        $task = Task::forUser($user)->find($taskId);

        $wasCurrent = $state->taskId === $taskId;
        $index = $wasCurrent ? false : array_search($taskId, $state->plan, true);
        $minutes = $state->minutesFor($taskId);

        $record = null;
        if ($reason !== null && $reason !== '' && $task !== null && ! $task->is_completed) {
            $record = $this->setAside->apply($user, $taskId, $reason, $detail, $now);
        }

        $this->sessions->removeFromPlan($user, $taskId, $now);

        $added = null;
        $first = $record['created'] ?? ($reason === 'blocked' ? Task::forUser($user)->whereKey($taskId)->value('waits_on_id') : null);
        if ($first !== null && Task::forUser($user)->active()->whereKey($first)->exists()) {
            $after = $this->sessions->current($user, $now);
            if ($after->phase !== Phase::Idle && $after->taskId !== (int) $first && ! in_array((int) $first, $after->plan, true)) {
                $added = (int) $first;
                $wasCurrent
                    ? $this->sessions->switchTo($user, $added, $now)
                    : $this->sessions->addToPlan($user, $added, index: $index === false ? null : $index, now: $now);
            }
        }

        return [
            'task' => $taskId,
            'title' => (string) ($task?->title ?? ''),
            'index' => $index === false ? null : $index,
            'current' => $wasCurrent,
            'minutes' => $minutes,
            'record' => $record,
            'added' => $added,
            'ended' => $this->sessions->current($user, $now)->phase === Phase::Idle,
        ];
    }

    /** "Rückgängig": the reason's changes go and the task comes back to where it stood in the plan. */
    public function undo(User $user, array $taken, ?CarbonImmutable $now = null): void
    {
        if (($taken['record'] ?? null) !== null) {
            $this->setAside->undo($user, $taken['record']);
        }

        $state = $this->sessions->current($user, $now);
        $task = Task::forUser($user)->active()->find($taken['task']);
        if ($task === null || $state->phase === Phase::Idle) {
            return;
        }

        $added = $taken['added'] ?? null;
        if ($added !== null && $added !== $state->taskId) {
            $this->sessions->removeFromPlan($user, $added, $now);
        }

        // What took the current place gives it back (it does not stay on top of the plan).
        $taken['current']
            ? $this->sessions->switchTo($user, $task->id, $now, keepCurrent: $added === null || $added !== $state->taskId)
            : $this->sessions->addToPlan($user, $task->id, $taken['minutes'] ?? null, $taken['index'] ?? null, $now);
    }
}
