<?php

namespace App\Hub;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use NothingToDo\HubClient\HubAccounts;
use NothingToDo\HubClient\HubClient;
use Throwable;

/**
 * Hub persona review, „Für die App-Sessions“ (2026-12-17): „Verbunden mit dem nothing-to-do hub“ must be honest. The
 * local link (users.hub_sub) only says this app knows the hub; whether the hub still knows this app for the person
 * (the connection removed in the hub, the person gone there) only the hub can say. So the settings ask it, the same
 * way the SDK's app switcher does (GET api/v1/launcher?hubuser=…):
 *
 * - `ok`: the hub answered for this person.
 * - `gone`: 403 / 404 / 410, the hub does not know this person for this app any more.
 * - `unreachable`: no answer, 401 (the app's token; forgotten, so the next try gets a new one), 429 or 5xx: nothing
 *   is known, the card says so instead of claiming either.
 * - `off`: no hub set up or not linked here.
 *
 * Cached for a minute per person (not `gone`), so the settings page costs the hub at most one short call (2 s timeout).
 */
final class HubConnection
{
    public const CACHE_SECONDS = 60;

    public function __construct(private readonly HubClient $client) {}

    public function status(Authenticatable $user): string
    {
        $sub = HubAccounts::subOf($user);
        if (! $this->client->configured() || $sub === null) {
            return 'off';
        }

        $key = 'hub-connection:'.sha1($sub);
        if (is_string($known = Cache::get($key))) {
            return $known;
        }

        $status = $this->ask($sub);
        // „gone“ is not kept: right after „Neu verbinden“ the next look must ask again.
        if ($status !== 'gone') {
            Cache::put($key, $status, self::CACHE_SECONDS);
        }

        return $status;
    }

    private function ask(string $sub): string
    {
        try {
            $response = Http::timeout(2)->connectTimeout(1)
                ->withToken($this->client->bearerToken())
                ->acceptJson()
                ->get($this->client->url('api/v1/launcher'), ['hubuser' => $sub]);
        } catch (Throwable) {
            return 'unreachable';
        }

        if ($response->successful()) {
            return 'ok';
        }
        if (in_array($response->status(), [403, 404, 410], true)) {
            return 'gone';
        }
        if ($response->status() === 401) {
            $this->client->forgetBearerToken();
        }

        return 'unreachable';
    }

    /** After connecting or disconnecting: ask the hub again next time. */
    public function forget(Authenticatable $user): void
    {
        if (($sub = HubAccounts::subOf($user)) !== null) {
            Cache::forget('hub-connection:'.sha1($sub));
        }
    }
}
