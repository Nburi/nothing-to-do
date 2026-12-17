<?php

namespace App\Hub;

use App\Models\EventCategory;
use App\Models\HubReport;
use App\Models\Task;
use App\Models\User;
use App\Services\Planning\WeekPlanReader;
use App\Support\UserClock;
use Carbon\CarbonImmutable;
use NothingToDo\HubClient\Facades\Hub;
use NothingToDo\HubClient\HubAccounts;
use NothingToDo\HubClient\Jobs\SendEvents;
use Throwable;

/**
 * Reports `deadline` and `block` to the hub (docs/family.md 6.2): always the whole state or `deleted`, a growing
 * revision, a url back. Only for people connected to the hub (Hub::reportsFor) — for everyone else, and without a hub,
 * nothing happens at all (K2). Sending is queued by the SDK (retries 1 min … 24 h); HubDeliveryTracker marks what
 * became of each report. Nothing here throws into a request: a hub problem must never break saving a task.
 *
 * - A deadline goes out when it appears or changes, `deleted` when the task is done, deleted, moved to Later or loses
 *   its dates. Tasks from a sink (`hub_link_id`) never go out (loop protection).
 * - Blocks: the occurrences of the next 14 days; a change of the week plan sends what changed and `deleted` for what is
 *   gone. A daily run (`hub:report-blocks`) moves the window on.
 */
final class HubReporter
{
    public function __construct(private readonly WeekPlanReader $reader = new WeekPlanReader) {}

    public function task(Task $task, bool $force = false): void
    {
        if (! Hub::configured()) {
            return; // no hub: not even a query (this runs on every save of a task)
        }

        $this->guard(function () use ($task, $force) {
            $user = $task->user;
            if ($user === null || ! self::reportsFor($user)) {
                return;
            }

            $subject = "deadline/{$task->id}";
            $row = HubReport::where('user_id', $user->id)->where('subject', $subject)->first();

            if (HubShapes::reportsDeadline($task)) {
                $data = HubShapes::deadline($task);
                $fingerprint = HubShapes::fingerprint($data);
                if (! $force && $row !== null && ! $row->deleted && $row->fingerprint === $fingerprint && $row->status !== HubReport::FAILED) {
                    return; // nothing the hub would see changed (a new place on the board, say)
                }
                $this->upserted($user, 'deadline', (string) $task->id, $data, $fingerprint);
            } elseif ($row !== null && (! $row->deleted || $force)) {
                $this->gone($user, 'deadline', (string) $task->id);
            }
        });
    }

    /** @param  list<string>  $only  subjects to send again even when unchanged (Erneut senden) */
    public function blocks(User $user, array $only = []): void
    {
        $this->guard(function () use ($user, $only) {
            if (! self::reportsFor($user)) {
                return;
            }

            $today = UserClock::now($user)->toDateString();
            $current = $this->currentBlocks($user, $today);
            $rows = HubReport::where('user_id', $user->id)->where('resource', 'block')->get()->keyBy('subject');

            foreach ($current as $id => $data) {
                $row = $rows->get("block/{$id}");
                $fingerprint = HubShapes::fingerprint($data);
                $again = in_array("block/{$id}", $only, true);
                if ($row === null || $row->deleted || $row->fingerprint !== $fingerprint || $row->status === HubReport::FAILED || $again) {
                    $this->upserted($user, 'block', $id, $data, $fingerprint);
                }
            }

            foreach ($rows as $row) {
                $date = substr($row->recordId(), 0, 10);
                if ($date < $today) {
                    $row->delete(); // past: it stays in the other app as it was, nothing to track
                } elseif (! isset($current[$row->recordId()]) && (! $row->deleted || in_array($row->subject, $only, true))) {
                    $this->gone($user, 'block', $row->recordId());
                }
            }
        });
    }

    /**
     * Whether this person's records go to the hub: a hub is set up AND the person is connected (`hub_sub`). Stricter
     * than Hub::reportsFor(), which on level 2 (no client id) says yes for everyone and would send every account's
     * records without a person, to the hub's one owner.
     */
    public static function reportsFor(?User $user): bool
    {
        return $user !== null && Hub::reportsFor($user) && HubAccounts::isConnected($user);
    }

    /** „Erneut senden“: every failed or hanging report of this person goes out again with today's state. */
    public function retry(User $user): int
    {
        $rows = $this->troubled($user);

        foreach ($rows->where('resource', 'deadline') as $row) {
            $task = Task::withTrashed()->where('user_id', $user->id)->find((int) $row->recordId());
            $task === null ? $this->gone($user, 'deadline', $row->recordId()) : $this->task($task, force: true);
        }

        $blocks = $rows->where('resource', 'block')->pluck('subject')->all();
        if ($blocks !== []) {
            $this->blocks($user, $blocks);
        }

        return $rows->count();
    }

    /** Failed reports, and pending ones older than STALE_MINUTES (no queue worker). */
    public function troubled(User $user)
    {
        return HubReport::where('user_id', $user->id)
            ->where(fn ($q) => $q->where('status', HubReport::FAILED)
                ->orWhere(fn ($q) => $q->where('status', HubReport::PENDING)->where('updated_at', '<', now()->subMinutes(HubReport::STALE_MINUTES))))
            ->get();
    }

    /** @return list<array{subject: string, revision: int, data: array}> the current state, for the hub's snapshot */
    public function snapshot(User $user, string $resource): array
    {
        $revision = (int) floor(microtime(true) * 1000);

        if ($resource === 'deadline') {
            return Task::forUser($user)->active()->whereNull('hub_link_id')->where('list', '!=', Task::LATER)
                ->where(fn ($q) => $q->whereNotNull('hard_deadline')->orWhereNotNull('soft_deadline')->orWhereNotNull('deadline')->orWhereNotNull('due_date'))
                ->with('area')->get()
                ->filter(fn (Task $t) => HubShapes::reportsDeadline($t))
                ->map(fn (Task $t) => ['subject' => "deadline/{$t->id}", 'revision' => $revision, 'data' => HubShapes::deadline($t)])
                ->values()->all();
        }

        $current = $this->currentBlocks($user, UserClock::now($user)->toDateString());

        return array_values(array_map(fn (string $id, array $data) => ['subject' => "block/{$id}", 'revision' => $revision, 'data' => $data], array_keys($current), $current));
    }

    /** @return array<string, array<string, mixed>> block id => shape, for today and the next days */
    private function currentBlocks(User $user, string $today): array
    {
        $to = CarbonImmutable::parse($today)->addDays(HubShapes::BLOCK_DAYS - 1)->toDateString();
        $categories = EventCategory::where('user_id', $user->id)->get()->keyBy('id')->all();
        [$templates, $events] = HubShapes::buffers($user->id);

        // Loop protection (docs/family.md 6.2): appointments that came in through the `appointments` sink are never
        // reported back as a block.
        $fromHub = array_flip(\App\Models\ScheduleEvent::where('user_id', $user->id)->whereNotNull('hub_link_id')->pluck('id')->all());

        $out = [];
        foreach ($this->reader->blocks($user, $today, $to) as $blocks) {
            foreach ($blocks as $block) {
                if ($block->eventId !== null && isset($fromHub[$block->eventId])) {
                    continue;
                }
                $out[HubShapes::blockId($block)] = HubShapes::block($block, $categories, $templates, $events);
            }
        }

        return $out;
    }

    private function upserted(User $user, string $resource, string $id, array $data, string $fingerprint): void
    {
        $revision = $this->nextRevision($user, "{$resource}/{$id}");
        $this->send($user, Hub::event("{$resource}.upserted", $resource, $id, $revision, $user, $data), $resource, $id, $fingerprint, $revision, false);
    }

    private function gone(User $user, string $resource, string $id): void
    {
        $revision = $this->nextRevision($user, "{$resource}/{$id}");
        $this->send($user, Hub::event("{$resource}.deleted", $resource, $id, $revision, $user), $resource, $id, null, $revision, true);
    }

    /** Milliseconds now, but always above the last revision of this record (two saves in one millisecond). */
    private function nextRevision(User $user, string $subject): int
    {
        $last = (int) HubReport::where('user_id', $user->id)->where('subject', $subject)->value('revision');

        return max((int) floor(microtime(true) * 1000), $last + 1);
    }

    /**
     * Like Hub::emit(), but the report is written down before the event is queued: on a queue that sends at once
     * (sync) the answer would otherwise arrive before there is a row to mark (HubDeliveryTracker).
     */
    private function send(User $user, array $event, string $resource, string $id, ?string $fingerprint, int $revision, bool $deleted): void
    {
        if (! Hub::configured() || ! isset($event['hubuser'])) {
            return; // no hub, or no hub account: never a report without its person (this app has many accounts)
        }

        HubReport::updateOrCreate(
            ['user_id' => $user->id, 'subject' => "{$resource}/{$id}"],
            ['resource' => $resource, 'event_id' => $event['id'], 'fingerprint' => $fingerprint, 'revision' => $revision,
                'deleted' => $deleted, 'status' => HubReport::PENDING, 'reason' => null],
        );

        SendEvents::dispatch([$event])
            ->onConnection(config('hub-client.events.connection'))
            ->onQueue(config('hub-client.events.queue'))
            ->afterCommit();
    }

    private function guard(callable $work): void
    {
        try {
            $work();
        } catch (Throwable $e) {
            report($e); // bookkeeping for the hub must never break saving in the app (K2)
        }
    }
}
