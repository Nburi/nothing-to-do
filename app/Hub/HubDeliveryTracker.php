<?php

namespace App\Hub;

use App\Models\HubReport;
use Illuminate\Http\Client\Events\ConnectionFailed;
use Illuminate\Http\Client\Events\ResponseReceived;
use Illuminate\Http\Client\Request;
use Illuminate\Queue\Events\JobFailed;
use NothingToDo\HubClient\Facades\Hub;
use NothingToDo\HubClient\Jobs\SendEvents;
use Throwable;

/**
 * Watches what becomes of the reports HubReporter queued (K4, the Agenda's pattern). The SDK sends and retries them
 * (SendEvents); this listens to the answers on the way:
 * - accepted (2xx): sent,
 * - refused (4xx other than 401/429): failed, the same report would be refused again,
 * - hub down, overloaded or token refused: still pending, the queue tries again (final on the sync queue),
 * - the queue gave up after its last try: failed.
 * It never throws: bookkeeping must not break sending, and sending must not break the app.
 */
final class HubDeliveryTracker
{
    public function responseReceived(ResponseReceived $event): void
    {
        if (! $this->isEventsRequest($event->request)) {
            return;
        }

        $status = $event->response->status();
        match (true) {
            $event->response->successful() => $this->settle($event->request, HubReport::SENT, null),
            $status >= 400 && $status < 500 && ! in_array($status, [401, 429], true) => $this->settle($event->request, HubReport::FAILED, HubReport::REFUSED),
            default => $this->settle($event->request, $this->retries() ? HubReport::PENDING : HubReport::FAILED, HubReport::UNREACHABLE),
        };
    }

    public function connectionFailed(ConnectionFailed $event): void
    {
        if ($this->isEventsRequest($event->request)) {
            $this->settle($event->request, $this->retries() ? HubReport::PENDING : HubReport::FAILED, HubReport::UNREACHABLE);
        }
    }

    public function jobFailed(JobFailed $event): void
    {
        $this->guard(function () use ($event) {
            $payload = $event->job->payload();
            if (($payload['data']['commandName'] ?? null) !== SendEvents::class) {
                return;
            }

            $job = unserialize($payload['data']['command'], ['allowed_classes' => [SendEvents::class]]);
            if ($job instanceof SendEvents) {
                $this->mark(array_column($job->events, 'id'), HubReport::FAILED, HubReport::GAVE_UP);
            }
        });
    }

    private function isEventsRequest(Request $request): bool
    {
        return Hub::configured() && strtok($request->url(), '?') === Hub::url('api/v1/events');
    }

    private function retries(): bool
    {
        return (config('hub-client.events.connection') ?? config('queue.default')) !== 'sync';
    }

    private function settle(Request $request, string $status, ?string $reason): void
    {
        $this->guard(function () use ($request, $status, $reason) {
            $events = json_decode($request->body(), true);
            if (is_array($events)) {
                $events = array_is_list($events) ? $events : [$events];
                $this->mark(array_filter(array_map(fn ($e) => is_array($e) ? ($e['id'] ?? null) : null, $events)), $status, $reason);
            }
        });
    }

    /** @param  array<int, string>  $ids */
    private function mark(array $ids, string $status, ?string $reason): void
    {
        if ($ids !== []) {
            HubReport::whereIn('event_id', array_values($ids))->update(['status' => $status, 'reason' => $reason, 'updated_at' => now()]);
        }
    }

    private function guard(callable $work): void
    {
        try {
            $work();
        } catch (Throwable $e) {
            report($e);
        }
    }
}
