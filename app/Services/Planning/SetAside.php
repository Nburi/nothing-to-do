<?php

namespace App\Services\Planning;

use App\Models\Task;
use App\Models\User;
use App\Planning\Pick\Blocking;
use App\Planning\Size;
use App\Support\UserClock;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Why a task leaves a work session (step focus-flex). The reason is always optional; each one tells the pick
 * engine something, so the task does not come straight back:
 *
 * - `blocked` "Blockiert durch …": the task waits on another open task (`waits_on_id`), an existing one or a new
 *   To-do typed on the spot. It is not suggested until the blocker is done; the blocker carries its urgency.
 *   Decision 8 (Niels, 2026-12-17): only inside one project or one group (Task::canWaitOn). A loose task has
 *   no "Blockiert durch"; a typed blocker lands in the same project (and stage) or group.
 * - `waiting` "Wartet auf …": on someone or something outside (a short note). Set aside until a day.
 * - `not_today` "Heute nicht": set aside until tomorrow.
 * - `too_big` "Zu gross": an optional first piece that fits now becomes a Quick To-do the task waits on (in a
 *   project or group; a loose task gets the piece without the link, decision 8).
 * - `not_needed` "Nicht mehr nötig": the task is deleted (soft, undoable like every delete).
 *
 * Every change returns what it changed, so "Rückgängig" can put it back exactly (undo()).
 */
final class SetAside
{
    public const REASONS = ['blocked', 'waiting', 'not_today', 'too_big', 'not_needed'];

    /** "Wartet auf …" offers these days to come back (from today). */
    public const WAIT_DAYS = [1, 3, 7];

    public const NOTE_MAX = 120;

    /**
     * @param  array{blocker_id?: mixed, title?: mixed, note?: mixed, days?: mixed}  $detail
     * @return array{task: int, reason: string, before: array<string, mixed>, created: ?int, deleted: bool, title: ?string}
     *
     * @throws ValidationException with the field to show the message at: blocker, title, note, days, reason
     * @throws ModelNotFoundException the task is not one of the user's open tasks
     */
    public function apply(User $user, int $taskId, string $reason, array $detail = [], ?CarbonImmutable $now = null): array
    {
        if (! in_array($reason, self::REASONS, true)) {
            throw ValidationException::withMessages(['reason' => __('focus.reasons.unknown')]);
        }

        $task = Task::forUser($user)->active()->findOrFail($taskId);
        $before = ['waits_on_id' => $task->waits_on_id, 'snoozed_until' => $task->snoozed_until?->toDateString(), 'waiting_for' => $task->waiting_for];
        $today = UserClock::now($user, $now)->toDateString();

        return DB::transaction(function () use ($user, $task, $reason, $detail, $before, $today) {
            $record = ['task' => $task->id, 'reason' => $reason, 'before' => $before, 'created' => null, 'deleted' => false, 'title' => null];

            switch ($reason) {
                case 'blocked':
                    if (! $task->canWait()) {
                        throw ValidationException::withMessages(['reason' => __('focus.reasons.blocked_loose')]);
                    }
                    $blocker = $this->blocker($user, $task, $detail);
                    $this->link($user, $task, $blocker);
                    $record['title'] = $blocker->title;
                    $record['created'] = $blocker->wasRecentlyCreated ? $blocker->id : null;
                    break;

                case 'waiting':
                    $data = Validator::make($detail, [
                        'note' => ['nullable', 'string', 'max:'.self::NOTE_MAX],
                        'days' => ['required', 'integer', Rule::in(self::WAIT_DAYS)],
                    ], [
                        'note.max' => __('focus.reasons.note_too_long', ['max' => self::NOTE_MAX]),
                        'days.*' => __('focus.reasons.days_required'),
                    ])->validate();
                    $note = trim((string) ($data['note'] ?? '')) ?: null;
                    $until = CarbonImmutable::parse($today)->addDays((int) $data['days'])->toDateString();
                    // Persona review R1: a hard deadline is never slept through. The task comes back on its deadline at the
                    // latest (tomorrow at the earliest), and the notice says why it comes back sooner.
                    $planned = $task->toPlannedTask();
                    $hard = $planned->bindingIsHard() ? $planned->bindingDeadline() : null;
                    if ($hard !== null && $until > $hard) {
                        $until = max(CarbonImmutable::parse($today)->addDay()->toDateString(), $hard);
                        $record['capped'] = true;
                    }
                    $task->forceFill(['snoozed_until' => $until, 'waiting_for' => $note])->save();
                    $record['title'] = $until;
                    break;

                case 'not_today':
                    $task->forceFill(['snoozed_until' => CarbonImmutable::parse($today)->addDay()->toDateString()])->save();
                    break;

                case 'too_big':
                    $title = trim((string) ($detail['title'] ?? ''));
                    if ($title !== '') {
                        $piece = $this->newTask($user, $task, $title, 'title', Size::Quick);
                        if ($task->canWait()) {
                            $this->link($user, $task, $piece);
                        }
                        $record['created'] = $piece->id;
                        $record['title'] = $piece->title;
                    }
                    break;

                case 'not_needed':
                    $task->delete();
                    $record['deleted'] = true;
                    break;
            }

            return $record;
        });
    }

    /**
     * "Rückgängig": the task gets back its link, snooze and note, a deleted task comes back, and a blocker or
     * piece that was typed on the spot goes again (only while it is still open and nothing else waits on it).
     */
    public function undo(User $user, array $record): ?Task
    {
        return DB::transaction(function () use ($user, $record) {
            if ($record['deleted'] ?? false) {
                Task::forUser($user)->onlyTrashed()->whereKey($record['task'])->first()?->restore();
            }

            $task = Task::forUser($user)->active()->find($record['task']);
            $task?->forceFill(array_intersect_key($record['before'] ?? [], array_flip(['waits_on_id', 'snoozed_until', 'waiting_for'])))->save();

            if (($created = $record['created'] ?? null) !== null) {
                $made = Task::forUser($user)->active()->find($created);
                if ($made !== null && ! Task::forUser($user)->active()->where('waits_on_id', $made->id)->exists()) {
                    $made->delete();
                }
            }

            return $task;
        });
    }

    /** The task waits on nothing any more ("Nicht mehr blockiert"). */
    public function unblock(User $user, int $taskId): Task
    {
        $task = Task::forUser($user)->findOrFail($taskId);
        $task->forceFill(['waits_on_id' => null])->save();

        return $task;
    }

    /** The task is back in the running ("Nicht mehr warten"): snooze and note go. */
    public function wake(User $user, int $taskId): Task
    {
        $task = Task::forUser($user)->findOrFail($taskId);
        $task->forceFill(['snoozed_until' => null, 'waiting_for' => null])->save();

        return $task;
    }

    /**
     * "$task waits on $blocker", refused when the two would wait on each other (directly or round a chain).
     *
     * @throws ValidationException on `blocker`
     */
    public function link(User $user, Task $task, Task $blocker): void
    {
        $links = Task::forUser($user)->active()->whereNotNull('waits_on_id')->pluck('waits_on_id', 'id')->map(fn ($on) => (int) $on)->all();
        unset($links[$task->id]);

        if ($blocker->id === $task->id || Blocking::wouldLoop($links, $task->id, $blocker->id)) {
            throw ValidationException::withMessages(['blocker' => __('focus.reasons.loop', ['title' => $blocker->title])]);
        }
        if (! $task->canWaitOn($blocker)) {
            throw ValidationException::withMessages(['blocker' => __('focus.reasons.blocker_outside')]);
        }

        $task->forceFill(['waits_on_id' => $blocker->id])->save();
    }

    /** The blocker the user chose: one of their open tasks, or a new To-do from the typed title. */
    private function blocker(User $user, Task $task, array $detail): Task
    {
        $id = $detail['blocker_id'] ?? null;
        if ($id !== null && $id !== '') {
            if (! is_numeric($id)) {
                throw ValidationException::withMessages(['blocker' => __('focus.reasons.blocker_gone')]);
            }
            $blocker = Task::forUser($user)->active()->find((int) $id);
            if ($blocker === null) {
                throw ValidationException::withMessages(['blocker' => __('focus.reasons.blocker_gone')]);
            }

            return $blocker;
        }

        $title = trim((string) ($detail['title'] ?? ''));
        if ($title === '') {
            throw ValidationException::withMessages(['blocker' => __('focus.reasons.blocker_required')]);
        }

        return $this->newTask($user, $task, $title, 'blocker', null);
    }

    /**
     * A new To-do typed on the spot: it lands in To-dos like a capture, in the same area as the task it frees,
     * and inside the same project (and stage) or group, so that page shows the "wartet auf" too.
     */
    private function newTask(User $user, Task $for, string $title, string $field, ?Size $size): Task
    {
        try {
            $new = app(Capture::class)->into($user, $title, 'todos');
        } catch (ValidationException $e) {
            throw ValidationException::withMessages([$field => $e->validator->errors()->first()]);
        }

        $new->forceFill(array_filter([
            'area_id' => $for->area_id,
            'project_id' => $for->project_id,
            'stage_id' => $for->project_id !== null ? $for->stage_id : null,
            'group_id' => $for->project_id === null ? $for->group_id : null,
            'size' => $size,
        ], fn ($v) => $v !== null))->save();
        $new->wasRecentlyCreated = true;

        return $new;
    }
}
