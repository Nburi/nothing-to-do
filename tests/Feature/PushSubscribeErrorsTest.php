<?php

namespace Tests\Feature;

use App\Livewire\Settings;
use App\Livewire\Shell\NudgeTimes;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * "I cannot subscribe to push": every way it can fail ends in a plain German sentence with what to do,
 * on the new settings card and the old one. The browser logic itself (resources/js/app.js) cannot run
 * under PHPUnit; what is pinned here is what the server hands to it and that no reason lacks a sentence.
 */
class PushSubscribeErrorsTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('de');
        $this->user = User::factory()->create(['onboarding_completed_at' => now()]);
    }

    /** @return list<string> every reason code the browser code can end in */
    private function reasonCodesInTheBrowserCode(): array
    {
        $js = file_get_contents(base_path('resources/js/app.js'));

        preg_match_all("/reason: '(\w+)'/", $js, $returned);
        preg_match_all("/fail\('(?:failed|denied|unsupported)', '(\w+)'\)/", $js, $failed);
        preg_match_all("/return this\.fail\('\w+', (?:unsupported|result\.reason|'(\w+)')\)/", $js, $named);

        // Reasons produced by name inside pushCard (no_key, bad_key_server, server) and by pushUnsupportedReason().
        preg_match_all("/return '(insecure|ios_home|unsupported)'/", $js, $unsupported);

        return array_values(array_unique(array_merge($returned[1], $failed[1], array_filter($named[1]), $unsupported[1])));
    }

    public function test_every_reason_code_in_the_browser_code_has_a_sentence_in_both_languages(): void
    {
        $codes = $this->reasonCodesInTheBrowserCode();

        $this->assertNotEmpty($codes);
        $this->assertEqualsCanonicalizing(
            ['unsupported', 'insecure', 'ios_home', 'denied', 'dismissed', 'bad_key', 'no_service_worker', 'push_service', 'unknown', 'no_key', 'bad_key_server', 'server'],
            $codes,
            'The reason codes in resources/js/app.js changed: update lang/de/push.php and lang/en/push.php.',
        );

        foreach (['de', 'en'] as $locale) {
            foreach ($codes as $code) {
                $this->assertNotSame("push.reasons.{$code}", trans("push.reasons.{$code}", [], $locale), "{$locale}: no sentence for {$code}");
            }
        }
    }

    public function test_both_languages_have_the_same_reasons(): void
    {
        $this->assertSame(
            array_keys(trans('push.reasons', [], 'de')),
            array_keys(trans('push.reasons', [], 'en')),
        );
    }

    public function test_no_sentence_is_a_raw_exception_and_each_one_says_what_to_do(): void
    {
        foreach (trans('push.reasons', [], 'de') as $code => $sentence) {
            $this->assertStringNotContainsString('Exception', $sentence, $code);
            $this->assertStringNotContainsString('undefined', $sentence, $code);
            $this->assertMatchesRegularExpression('/[.]$/', $sentence, "{$code} is not a finished sentence");
        }
    }

    public function test_the_new_settings_card_has_no_key_problem_on_a_server_with_a_valid_pair(): void
    {
        $this->actingAs($this->user)->get('/board/settings')->assertOk()
            ->assertSee('data-push-status', false)
            ->assertDontSee('data-push-key-problem', false);
    }

    public function test_the_new_settings_card_flags_a_server_without_keys(): void
    {
        config(['webpush.vapid.public_key' => '', 'webpush.vapid.private_key' => '']);

        $this->actingAs($this->user)->get('/board/settings')->assertOk()
            ->assertSee('data-push-key-problem="missing"', false)
            ->assertSee('data-push-message', false);
    }

    public function test_the_new_settings_card_flags_keys_that_do_not_decode(): void
    {
        config(['webpush.vapid.public_key' => 'not-a-key']);

        $this->actingAs($this->user)->get('/board/settings')->assertOk()
            ->assertSee('data-push-key-problem="invalid"', false);
    }

    public function test_the_old_settings_page_uses_the_same_card_and_flags_a_server_without_keys(): void
    {
        config(['webpush.vapid.public_key' => null, 'webpush.vapid.private_key' => null]);

        $this->actingAs($this->user)->get('/app/settings')->assertOk()
            ->assertSee('pushCard(', false)
            ->assertSee("keyProblem: 'missing'", false)
            ->assertSee('data-push-message', false);
    }

    public function test_the_new_card_hands_the_browser_the_public_key_and_every_sentence(): void
    {
        $html = $this->actingAs($this->user)->get('/board/settings')->assertOk()->getContent();

        $this->assertStringContainsString('pushCard(', $html);
        $this->assertStringContainsString(config('webpush.vapid.public_key'), $html);
        $this->assertStringContainsString('no_service_worker', $html);
        $this->assertStringContainsString('push_service', $html);
    }

    public function test_saving_a_subscription_answers_true_so_the_browser_can_tell_it_worked(): void
    {
        Livewire::actingAs($this->user)->test(NudgeTimes::class)
            ->call('subscribeToPush', 'https://push.example.com/abc', 'p256dh-key', 'auth-token')
            ->assertReturned(true);

        $this->assertDatabaseHas('push_subscriptions', ['user_id' => $this->user->id, 'endpoint' => 'https://push.example.com/abc']);
    }

    public function test_a_rejected_endpoint_adds_an_error_and_saves_nothing(): void
    {
        Livewire::actingAs($this->user)->test(Settings::class)
            ->call('subscribeToPush', 'https://127.0.0.1/abc', 'key', 'token')
            ->assertHasErrors(['endpoint']);

        $this->assertDatabaseCount('push_subscriptions', 0);
    }
}
