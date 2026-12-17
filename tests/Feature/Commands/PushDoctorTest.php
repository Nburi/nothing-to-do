<?php

namespace Tests\Feature\Commands;

use App\Models\PushSubscription;
use App\Models\User;
use App\Support\PushKeys;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * `php artisan app:push-doctor`: read-only, one exact fix line per problem. The test environment
 * (tests/bootstrap.php) carries a fresh valid key pair, so every case that needs a problem breaks one value.
 */
class PushDoctorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['webpush.vapid.subject' => 'mailto:niels@nothing-to-do.example', 'app.url' => 'https://dev.nothing-to-do.example']);
    }

    private function useKeys(string $public, string $private): void
    {
        config(['webpush.vapid.public_key' => $public, 'webpush.vapid.private_key' => $private]);
    }

    public function test_a_healthy_server_reports_no_problem(): void
    {
        $this->artisan('app:push-doctor')
            ->expectsOutputToContain('[ OK ] VAPID_PUBLIC_KEY: set, 65 bytes')
            ->expectsOutputToContain('[ OK ] VAPID_PRIVATE_KEY: set, 32 bytes')
            ->expectsOutputToContain('[ OK ] Key pair: private key matches public key')
            ->expectsOutputToContain('[ OK ] VAPID_SUBJECT: mailto:niels@nothing-to-do.example')
            ->expectsOutputToContain('[ OK ] APP_URL: https://dev.nothing-to-do.example')
            ->expectsOutputToContain('subscriptions: 0 on 0 account(s)')
            ->expectsOutputToContain('No problem found on the server')
            ->assertSuccessful();
    }

    public function test_empty_keys_fail_with_the_generate_fix(): void
    {
        $this->useKeys('', '');

        $this->artisan('app:push-doctor')
            ->expectsOutputToContain('[FAIL] VAPID_PUBLIC_KEY: is empty')
            ->expectsOutputToContain('[FAIL] VAPID_PRIVATE_KEY: is empty')
            ->expectsOutputToContain('Fix: php artisan app:push-doctor --generate')
            ->expectsOutputToContain('2 problems found.')
            ->assertFailed();
    }

    public function test_a_public_key_of_the_wrong_length_is_named_with_its_size(): void
    {
        $this->useKeys('abcd', config('webpush.vapid.private_key'));

        $this->artisan('app:push-doctor')
            ->expectsOutputToContain('[FAIL] VAPID_PUBLIC_KEY: is set but unusable: decodes to 3 bytes, expected 65')
            ->expectsOutputToContain('paste the key again without quotes or spaces')
            ->assertFailed();
    }

    public function test_a_key_with_stray_quotes_is_not_valid_base64url(): void
    {
        $this->useKeys('"'.config('webpush.vapid.public_key').'"', config('webpush.vapid.private_key'));

        $this->artisan('app:push-doctor')
            ->expectsOutputToContain('not base64url text')
            ->assertFailed();
    }

    public function test_a_private_key_from_another_pair_is_a_mismatch(): void
    {
        $this->useKeys(config('webpush.vapid.public_key'), PushKeys::generate()['private']);

        $this->artisan('app:push-doctor')
            ->expectsOutputToContain('[FAIL] Key pair: the private key does not belong to the public key')
            ->expectsOutputToContain('replace BOTH')
            ->assertFailed();
    }

    public function test_the_placeholder_subject_from_env_example_is_flagged(): void
    {
        config(['webpush.vapid.subject' => 'mailto:you@example.com']);

        $this->artisan('app:push-doctor')
            ->expectsOutputToContain('[FAIL] VAPID_SUBJECT: still the placeholder')
            ->assertFailed();
    }

    public function test_a_subject_that_is_neither_mailto_nor_https_is_flagged(): void
    {
        config(['webpush.vapid.subject' => 'niels@nothing-to-do.example']);

        $this->artisan('app:push-doctor')
            ->expectsOutputToContain('neither a mailto: address nor an https:// URL')
            ->assertFailed();
    }

    public function test_a_plain_http_app_url_is_flagged_but_localhost_is_fine(): void
    {
        config(['app.url' => 'http://dev.nothing-to-do.example']);

        $this->artisan('app:push-doctor')
            ->expectsOutputToContain('[FAIL] APP_URL: http://dev.nothing-to-do.example is not https://')
            ->assertFailed();

        config(['app.url' => 'http://localhost:8000']);

        $this->artisan('app:push-doctor')
            ->expectsOutputToContain('localhost counts as secure')
            ->assertSuccessful();
    }

    public function test_it_counts_subscriptions_and_accounts(): void
    {
        $users = User::factory()->count(2)->create();

        foreach ([[$users[0], 'a'], [$users[0], 'b'], [$users[1], 'c']] as [$user, $name]) {
            PushSubscription::storeFor($user, "https://push.example.com/{$name}", 'p', 'a', null);
        }

        $this->artisan('app:push-doctor')
            ->expectsOutputToContain('subscriptions: 3 on 2 account(s)')
            ->assertSuccessful();
    }

    public function test_generate_prints_a_matching_pair_and_writes_nothing(): void
    {
        $envBefore = is_file(base_path('.env')) ? md5_file(base_path('.env')) : null;

        $this->artisan('app:push-doctor --generate')
            ->expectsOutputToContain('Nothing was written')
            ->expectsOutputToContain('VAPID_PUBLIC_KEY=')
            ->expectsOutputToContain('VAPID_PRIVATE_KEY=')
            ->expectsOutputToContain('Production must keep its own pair')
            ->assertSuccessful();

        $this->assertSame($envBefore, is_file(base_path('.env')) ? md5_file(base_path('.env')) : null);
    }

    public function test_a_generated_pair_is_one_the_doctor_accepts(): void
    {
        $keys = PushKeys::generate();

        $this->useKeys($keys['public'], $keys['private']);

        $this->assertNull(PushKeys::problem());
        $this->assertTrue(PushKeys::inspect()['match']);
    }

    public function test_problem_codes_for_the_settings_cards(): void
    {
        $this->useKeys('', '');
        $this->assertSame('missing', PushKeys::problem());

        $this->useKeys(config('webpush.vapid.public_key'), '');
        $this->assertSame('missing', PushKeys::problem());

        $this->useKeys('abcd', 'abcd');
        $this->assertSame('invalid', PushKeys::problem());

        $this->useKeys(PushKeys::generate()['public'], PushKeys::generate()['private']);
        $this->assertSame('mismatch', PushKeys::problem());
    }
}
