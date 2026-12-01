<?php

namespace App\Support;

use Illuminate\Support\Str;
use Minishlink\WebPush\VAPID;

/**
 * Looks at the three VAPID values (config/webpush.php) and says what is wrong with them, without
 * ever sending anything. The one place that knows what a usable key pair is: the settings cards
 * ask it before offering "Mitteilungen erlauben", and `php artisan app:push-doctor` prints its
 * report. Web Push cannot work in any browser unless the server has a valid pair, so this is the
 * first thing to check when "subscribing does nothing".
 *
 * Problem codes, from worst to mildest (the first one found wins in problem()):
 *   missing   - the public or the private key is empty
 *   invalid   - the public key is not a 65 byte P-256 point, or the private key is not 32 bytes
 *   mismatch  - both decode, but the private key belongs to a different public key
 */
final class PushKeys
{
    /** The browser's applicationServerKey: an uncompressed P-256 point, 0x04 plus X and Y. */
    private const PUBLIC_KEY_BYTES = 65;

    private const PRIVATE_KEY_BYTES = 32;

    /** The value .env.example ships with; a real mail address or site must replace it. */
    private const PLACEHOLDER_SUBJECT = 'mailto:you@example.com';

    /**
     * The first problem with the configured pair, or null when it is usable. The settings cards
     * use this: one code, no detail, because a visitor cannot fix it anyway.
     *
     * @return 'missing'|'invalid'|'mismatch'|null
     */
    public static function problem(): ?string
    {
        $report = self::inspect();

        if (! $report['public']['set'] || ! $report['private']['set']) {
            return 'missing';
        }

        if (! $report['public']['valid'] || ! $report['private']['valid']) {
            return 'invalid';
        }

        return $report['match'] === false ? 'mismatch' : null;
    }

    /**
     * Everything the doctor prints, as plain data.
     *
     * @return array{
     *     subject: array{set: bool, valid: bool, placeholder: bool, value: ?string},
     *     public: array{set: bool, valid: bool, bytes: ?int, detail: ?string},
     *     private: array{set: bool, valid: bool, bytes: ?int, detail: ?string},
     *     match: ?bool
     * }
     */
    public static function inspect(): array
    {
        $subject = (string) config('webpush.vapid.subject');
        $public = self::inspectKey((string) config('webpush.vapid.public_key'), self::PUBLIC_KEY_BYTES);
        $private = self::inspectKey((string) config('webpush.vapid.private_key'), self::PRIVATE_KEY_BYTES);

        return [
            'subject' => [
                'set' => $subject !== '',
                'valid' => Str::startsWith($subject, ['mailto:', 'https://']) && strlen($subject) > 8,
                'placeholder' => $subject === self::PLACEHOLDER_SUBJECT,
                'value' => $subject !== '' ? $subject : null,
            ],
            'public' => $public,
            'private' => $private,
            'match' => $public['valid'] && $private['valid']
                ? self::privateMatchesPublic((string) config('webpush.vapid.private_key'), (string) config('webpush.vapid.public_key'))
                : null,
        ];
    }

    /**
     * A fresh key pair in the form the .env wants.
     *
     * @return array{public: string, private: string}
     */
    public static function generate(): array
    {
        $keys = VAPID::createVapidKeys();

        return ['public' => $keys['publicKey'], 'private' => $keys['privateKey']];
    }

    /** @return array{set: bool, valid: bool, bytes: ?int, detail: ?string} */
    private static function inspectKey(string $value, int $expectedBytes): array
    {
        if ($value === '') {
            return ['set' => false, 'valid' => false, 'bytes' => null, 'detail' => null];
        }

        $binary = self::decode($value);

        if ($binary === null) {
            return ['set' => true, 'valid' => false, 'bytes' => null, 'detail' => 'not base64url text (stray quotes, spaces or a PEM block?)'];
        }

        $bytes = strlen($binary);

        if ($bytes !== $expectedBytes) {
            return ['set' => true, 'valid' => false, 'bytes' => $bytes, 'detail' => "decodes to {$bytes} bytes, expected {$expectedBytes}"];
        }

        if ($expectedBytes === self::PUBLIC_KEY_BYTES && $binary[0] !== "\x04") {
            return ['set' => true, 'valid' => false, 'bytes' => $bytes, 'detail' => 'does not start with 0x04, so it is not an uncompressed P-256 point'];
        }

        return ['set' => true, 'valid' => true, 'bytes' => $bytes, 'detail' => null];
    }

    /** URL-safe or standard base64, with or without padding; null when it is neither. */
    private static function decode(string $value): ?string
    {
        if (preg_match('/^[A-Za-z0-9_\-+\/]+={0,2}$/', $value) !== 1) {
            return null;
        }

        $binary = base64_decode(strtr(rtrim($value, '='), '-_', '+/'), true);

        return $binary === false ? null : $binary;
    }

    /**
     * Derives the public point from the private scalar and compares it with the configured one.
     * OpenSSL computes the public half when it loads a bare SEC1 private key, so no EC maths is
     * written here. Null when OpenSSL cannot say (then the doctor does not claim a mismatch).
     */
    private static function privateMatchesPublic(string $private, string $public): ?bool
    {
        $d = self::decode($private);
        $point = self::decode($public);

        if ($d === null || $point === null || ! function_exists('openssl_pkey_get_private')) {
            return null;
        }

        // SEC1 ECPrivateKey { version 1, privateKey d, parameters prime256v1 }, DER encoded.
        $der = hex2bin('30310201010420').$d.hex2bin('a00a06082a8648ce3d030107');
        $pem = "-----BEGIN EC PRIVATE KEY-----\n".chunk_split(base64_encode($der), 64, "\n")."-----END EC PRIVATE KEY-----\n";

        $key = @openssl_pkey_get_private($pem);

        if ($key === false) {
            return null;
        }

        $details = openssl_pkey_get_details($key);

        if (! isset($details['ec']['x'], $details['ec']['y'])) {
            return null;
        }

        $derived = "\x04".str_pad($details['ec']['x'], 32, "\0", STR_PAD_LEFT).str_pad($details['ec']['y'], 32, "\0", STR_PAD_LEFT);

        return hash_equals($derived, $point);
    }
}
