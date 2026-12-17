<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets only the hub's per-user JWT through to the widget endpoints.
 *
 * Two things the hub-client's `hub` middleware doesn't do for this app:
 *
 * 1. It also accepts a plain API token (connection level 2, meant for apps with exactly one
 *    user) and then acts as "the first user in the table". That is wrong for nothing-to-do,
 *    which has many accounts: anyone holding HUB_API_TOKEN would be signed in as whoever
 *    happens to be the oldest account. Placed in front of `hub`, this turns such a request
 *    away before it can resolve to a user.
 * 2. A token that merely has the *shape* of a JWT (three dot-separated parts) but isn't one
 *    makes the underlying JWT library throw an exception `hub` doesn't catch — a 500 for
 *    something that is simply "not a valid token". The structure is checked here first, so
 *    that case is a plain 401. (The signature, issuer, audience and expiry are still `hub`'s.)
 */
class RequireHubUserToken
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->looksLikeAJwt((string) $request->bearerToken())) {
            return response()->json([
                'message' => 'Dieser Endpunkt antwortet nur auf Anfragen des Hubs im Namen eines Nutzers.',
            ], 401);
        }

        return $next($request);
    }

    /** Three base64url parts, the first two JSON objects: header and claims. */
    private function looksLikeAJwt(string $token): bool
    {
        $parts = explode('.', $token);

        if (count($parts) !== 3) {
            return false;
        }

        foreach ($parts as $part) {
            // A base64 string can't have a length of 1 modulo 4.
            if ($part === '' || strlen($part) % 4 === 1 || ! preg_match('/^[A-Za-z0-9_-]+$/', $part)) {
                return false;
            }
        }

        foreach ([$parts[0], $parts[1]] as $segment) {
            $json = json_decode((string) base64_decode(strtr($segment, '-_', '+/')), true);

            if (! is_array($json) || $json === [] || array_is_list($json)) {
                return false;
            }
        }

        return true;
    }
}
