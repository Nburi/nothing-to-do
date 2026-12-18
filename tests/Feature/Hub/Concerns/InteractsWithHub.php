<?php

namespace Tests\Feature\Hub\Concerns;

use Firebase\JWT\JWT;
use Illuminate\Support\Facades\Http;
use phpseclib4\Crypt\RSA;

/**
 * Plays the hub for the tests: a throwaway RSA key pair whose public half is served as JWKS
 * (the hub-client reads it via OpenID discovery over HTTP, which is faked), and a helper that
 * signs widget JWTs the way the hub does (docs/protocol/widgets.md §5, in the hub repository).
 *
 * The HUB_* values the app boots with come from phpunit.xml, never from a developer's .env.
 */
trait InteractsWithHub
{
    protected const HUB = 'https://hub.example.test';

    /** @var array{private: string, jwk: array<string, mixed>}|null generated once per test run, RSA keys are slow in pure PHP */
    private static ?array $hubKey = null;

    protected function fakeHubKeys(string $kid = 'hub-key-1'): void
    {
        self::$hubKey ??= (function () {
            // phpseclib instead of openssl_pkey_new(): works on Windows without an openssl.cnf.
            $key = RSA::createKey(2048);

            return [
                'private' => $key->toString('PKCS8'),
                'jwk' => json_decode($key->getPublicKey()->toString('JWK'), true)['keys'][0],
            ];
        })();

        $jwks = ['keys' => [self::$hubKey['jwk'] + ['alg' => 'RS256', 'use' => 'sig', 'kid' => $kid]]];

        Http::fake([
            self::HUB.'/.well-known/openid-configuration' => Http::response(['jwks_uri' => self::HUB.'/oauth/jwks']),
            self::HUB.'/oauth/jwks' => Http::response($jwks),
        ]);
    }

    /** A widget JWT as the hub issues it for the user it is acting for. */
    protected function hubJwt(string $sub, array $claims = [], string $kid = 'hub-key-1'): string
    {
        return JWT::encode($claims + [
            'iss' => self::HUB,
            'aud' => 'nothing-to-do',
            'sub' => $sub,
            'scope' => 'widgets',
            'iat' => time(),
            'exp' => time() + 60,
            'jti' => bin2hex(random_bytes(8)),
        ], self::$hubKey['private'], 'RS256', $kid);
    }

    /** A Logout Token as the hub issues it (OpenID Connect Back-Channel Logout 1.0, SDK 0.3 "Überall abmelden"). */
    protected function logoutJwt(string $sub, string $audience, array $claims = [], string $kid = 'hub-key-1'): string
    {
        return JWT::encode($claims + [
            'iss' => self::HUB,
            'aud' => $audience,
            'sub' => $sub,
            'iat' => time(),
            'exp' => time() + 120,
            'jti' => bin2hex(random_bytes(8)),
            'signed_out_at' => time(), // the hub's extra claim (SDK 932167a): when the person signed out
            'events' => ['http://schemas.openid.net/event/backchannel-logout' => new \stdClass],
        ], self::$hubKey['private'], 'RS256', $kid, ['typ' => 'logout+jwt']);
    }

    /** Calls a widget endpoint as the hub would, for the user linked to hub account $sub. */
    protected function asHub(string $sub): static
    {
        $this->fakeHubKeys();

        return $this->withToken($this->hubJwt($sub));
    }
}
