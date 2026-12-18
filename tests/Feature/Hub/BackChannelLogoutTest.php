<?php

namespace Tests\Feature\Hub;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use NothingToDo\HubClient\HubClientServiceProvider;
use Tests\Feature\Hub\Concerns\InteractsWithHub;
use Tests\TestCase;

/**
 * Round 2 (Niels 2026-12-18, "Black-Chanel logout: yes"), SDK 0.3 "Überall abmelden": when a person signs out in the
 * nothing-to-do hub, the hub calls nothing-to-do server to server and the person's web sessions here end. API and MCP
 * tokens stay: they are the person's own connections (Kurzbefehle, Claude), not a browser on a shared computer.
 */
class BackChannelLogoutTest extends TestCase
{
    use InteractsWithHub;
    use RefreshDatabase;

    private const URL = '/auth/hub/backchannel-logout';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'hub-client.url' => self::HUB,
            'hub-client.app_id' => 'nothing-to-do',
            'hub-client.client_id' => 'ntd-client',
            'hub-client.client_secret' => 'secret',
        ]);
        // The SDK registers its routes and the `hub.session` middleware only when it boots with a client id.
        (new HubClientServiceProvider(app()))->boot(app('router'));
        app('router')->getRoutes()->refreshNameLookups();
        $this->fakeHubKeys();
    }

    private function logout(string $sub, array $claims = []): \Illuminate\Testing\TestResponse
    {
        return $this->post(self::URL, ['logout_token' => $this->logoutJwt($sub, 'ntd-client', $claims)]);
    }

    public function test_signing_out_in_the_hub_ends_the_web_session_here(): void
    {
        $user = User::factory()->create(['hub_sub' => 'hub-markus', 'shell_tour_seen_at' => now()]);

        $this->actingAs($user)->get('/board')->assertOk();

        $this->logout('hub-markus')->assertOk();
        $this->assertNotNull($user->fresh()->hub_logged_out_at);

        // The session from before the logout ends on its next request.
        $this->actingAs($user->fresh())->get('/board')->assertRedirect();
        $this->assertGuest();
    }

    public function test_a_late_retry_leaves_a_session_started_after_the_sign_out(): void
    {
        // The hub retries a delivery that failed; the person had signed out 10 minutes ago and back in 5 minutes ago.
        $user = User::factory()->create(['hub_sub' => 'hub-markus', 'shell_tour_seen_at' => now()]);
        $session = [\NothingToDo\HubClient\Http\Middleware\EndLoggedOutSessions::SESSION_KEY => time() - 300];

        $this->logout('hub-markus', ['signed_out_at' => time() - 600])->assertOk();

        $this->actingAs($user->fresh())->withSession($session)->get('/board')->assertOk();
    }

    public function test_api_and_mcp_tokens_stay(): void
    {
        $user = User::factory()->create(['hub_sub' => 'hub-markus']);
        $token = $user->createToken('Kurzbefehle')->plainTextToken;

        $this->logout('hub-markus')->assertOk();

        $this->withToken($token)->getJson('/api/me')->assertOk();
        $this->assertSame(1, $user->tokens()->count());
    }

    public function test_a_token_the_hub_did_not_sign_for_this_app_is_refused(): void
    {
        $user = User::factory()->create(['hub_sub' => 'hub-markus']);

        $this->post(self::URL, ['logout_token' => $this->logoutJwt('hub-markus', 'another-app')])->assertStatus(400);
        $this->post(self::URL, [])->assertStatus(400);
        $this->assertNull($user->fresh()->hub_logged_out_at);
    }

    public function test_someone_who_never_used_the_hub_is_left_alone(): void
    {
        $user = User::factory()->create(['hub_sub' => null, 'shell_tour_seen_at' => now()]);

        $this->logout('hub-unknown')->assertOk();
        $this->actingAs($user)->get('/board')->assertOk();
    }

    public function test_the_manifest_tells_the_hub_where_to_call(): void
    {
        $this->getJson('/.well-known/nothing-to-do.json')
            ->assertOk()
            ->assertJsonPath('auth.backchannel_logout_uri', url(self::URL));
    }
}
