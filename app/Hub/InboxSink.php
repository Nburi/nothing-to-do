<?php

namespace App\Hub;

use App\Models\Task;
use App\Services\Planning\Capture;
use App\Support\TaskMutator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use NothingToDo\HubClient\Http\Controllers\SinkController;
use NothingToDo\HubClient\HubAccounts;

/**
 * The `inbox` sink (docs/family.md 6.2, link 4): a homework from the Agenda becomes a task in the Inbox.
 *
 * - Stored under the link id (`tasks.hub_link_id`), so a repeated delivery updates the same task, never a second one.
 * - Title, notes and the due date (as the soft deadline, "finished by") follow the source; `done: true` finishes the
 *   task, `done: false` opens it again. Where it lives (the list it was sorted into, size, area) stays the person's.
 * - The thread: source name, colours and url are kept and shown on the card („↳ aus Agenda“).
 * - DELETE removes it (soft, like every delete here). Never reported back (HubShapes::reportsDeadline).
 * - Only for a person connected to the hub: this app has many accounts, so a delivery without `hubuser` is refused
 *   instead of landing with "the first account" (the SDK's level-2 fallback).
 */
class InboxSink extends SinkController
{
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
            'due' => ['nullable', 'date_format:Y-m-d'],
            'done' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'url' => ['nullable', 'string', 'max:2000', 'regex:/^https?:\/\/\S+$/'],
        ], [], ['title' => 'Titel', 'due' => 'Fälligkeit'])->validate();

        $color = fn ($v) => is_string($v) && preg_match('/^#[0-9A-Fa-f]{6}$/', $v) ? $v : null;
        $thread = [
            'hub_source_name' => Str::limit(trim((string) ($event['hubsourcename'] ?? '')), 57) ?: null,
            'hub_source_color' => $color($event['hubsourcecolor'] ?? null),
            'hub_source_color_dark' => $color($event['hubsourcecolordark'] ?? null),
            'hub_source_url' => $data['url'] ?? null,
        ];

        DB::transaction(function () use ($user, $linkId, $data, $thread) {
            $task = Task::withTrashed()->where('user_id', $user->id)->where('hub_link_id', $linkId)->lockForUpdate()->first();
            if ($task === null) {
                $task = app(Capture::class)->inbox($user, $data['title']);
            } elseif ($task->trashed()) {
                $task->restore();
            }

            $task->forceFill([
                'title' => app(Capture::class)->text($data['title']),
                'notes' => $data['notes'] ?? null,
                'soft_deadline' => $data['due'] ?? null,
                'hub_link_id' => $linkId,
                ...$thread,
            ])->save();

            $done = (bool) ($data['done'] ?? false);
            if ($done !== (bool) $task->is_completed) {
                TaskMutator::applyUpdate($task, $user, ['is_completed' => $done]);
            }
        });
    }

    /** The link id comes from the URL: a short token, never longer than the column. */
    private static function checkLinkId(string $linkId): void
    {
        if (! preg_match('/^[A-Za-z0-9._:-]{1,100}$/', $linkId)) {
            throw ValidationException::withMessages(['link' => 'Die Verknüpfungs-ID ist ungültig.']);
        }
    }

    protected function delete(string $linkId, Model $user, array $event): bool
    {
        self::checkLinkId($linkId);

        return (bool) Task::where('user_id', $user->id)->where('hub_link_id', $linkId)->first()?->delete();
    }
}
