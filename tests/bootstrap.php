<?php

/*
 * PHPUnit bootstrap: Composer's autoloader, then a fresh VAPID key pair for this test process.
 *
 * The pair used to be written into phpunit.xml. A key in the repository, even a test-only one, is reported as a
 * leaked secret (GitGuardian, 17.12.2026), so every test process now makes its own and none is ever committed.
 * It is set before Laravel boots: config/webpush.php reads it through env() like a value from .env, and the
 * immutable .env loader cannot replace it with a developer's real key.
 *
 * The private key is 32 random bytes, and OpenSSL derives the public key from it. That needs no OpenSSL config
 * file. VAPID::createVapidKeys() needs one and fails on Windows PHP builds without it ("Unable to create the key").
 */

require __DIR__.'/../vendor/autoload.php';

(static function (): void {
    // Order n of the P-256 curve: a private key must lie in [1, n-1].
    $order = hex2bin('ffffffff00000000ffffffffffffffffbce6faada7179e84f3b9cac2fc632551');

    do {
        $private = random_bytes(32);
    } while (ltrim($private, "\0") === '' || strcmp($private, $order) >= 0);

    // SEC1 ECPrivateKey { version 1, privateKey, parameters [0] prime256v1 }; OpenSSL fills in the public key.
    $der = "\x30\x31\x02\x01\x01\x04\x20".$private."\xa0\x0a\x06\x08\x2a\x86\x48\xce\x3d\x03\x01\x07";
    $pem = "-----BEGIN EC PRIVATE KEY-----\n".chunk_split(base64_encode($der), 64, "\n")."-----END EC PRIVATE KEY-----\n";
    $key = openssl_pkey_get_private($pem);

    if ($key === false) {
        throw new RuntimeException('tests/bootstrap.php: OpenSSL could not read the generated VAPID test key.');
    }

    $point = openssl_pkey_get_details($key)['ec'];
    $public = "\x04".str_pad($point['x'], 32, "\0", STR_PAD_LEFT).str_pad($point['y'], 32, "\0", STR_PAD_LEFT);
    $base64Url = static fn (string $bytes): string => rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');

    foreach (['VAPID_PUBLIC_KEY' => $base64Url($public), 'VAPID_PRIVATE_KEY' => $base64Url($private)] as $name => $value) {
        putenv("{$name}={$value}");
        $_ENV[$name] = $value;
        $_SERVER[$name] = $value;
    }
})();
