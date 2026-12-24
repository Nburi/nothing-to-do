<?php

namespace Tests\Feature\Hub;

use App\Hub\HubShapes;
use App\Livewire\Shell\AccountSettings;
use App\Models\EventCategory;
use App\Models\HubReport;
use App\Models\Task;
use App\Models\User;
use App\Services\Planning\EveningReset;
use App\Services\Planning\WeekPlanEditor;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Laravel\Socialite\Two\User as SocialiteUser;
use Livewire\Livewire;
use NothingToDo\HubClient\Exceptions\AccountConflict;
use NothingToDo\HubClient\Facades\Hub;
use NothingToDo\HubClient\HubAccounts;
use NothingToDo\HubClient\HubClientServiceProvider;
use NothingToDo\HubClient\WebhookSignature;
use Tests\Feature\Hub\Concerns\AssertsHubSchemas;
use Tests\Feature\Hub\Concerns\InteractsWithHub;
use Tests\TestCase;

/**
 * Step family (docs/steps/family.md, the hub's docs/family.md §2–10): nothing-to-do alone and in the app family.
 */
class FamilyTest extends TestCase
{
    use AssertsHubSchemas;
    use InteractsWithHub;
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('de');
        $this->travelTo(CarbonImmutable::parse('2026-11-09 18:00', 'Europe/Zurich'));
        $this->user = User::factory()->create(['email' => 'lea@example.test', 'timezone_offset' => 1, 'timezone_auto_dst' => true]);
    }

    private function hub(bool $withAppToken = true): void
    {
        config([
            'hub-client.url' => self::HUB,
            'hub-client.app_id' => 'nothing-to-do',
            'hub-client.client_id' => 'ntd-client',
            'hub-client.client_secret' => 'secret',
            'hub-client.app_token' => $withAppToken ? 'ntd_app_test' : null,
            'hub-client.webhook_secret' => 'whsec_'.base64_encode(str_repeat('k', 32)),
        ]);
        // The SDK registers /auth/hub/* only when it boots with a client id; the test env has none (phpunit.xml).
        (new HubClientServiceProvider(app()))->boot(app('router'));
        app('router')->getRoutes()->refreshNameLookups();
    }

    private function connect(User $user, string $sub = 'hub-lea'): void
    {
        $user->forceFill(['hub_sub' => $sub])->save();
    }

    // ---- §2 alone --------------------------------------------------------------------------

    public function test_without_a_hub_no_page_says_hub(): void
    {
        app(EveningReset::class)->close($this->user);
        app(EveningReset::class)->answerBattery($this->user, null);

        $pages = [
            $this->get('/login')->assertOk()->getContent(),
            $this->get('/register')->assertOk()->getContent(),
        ];
        $this->actingAs($this->user);
        $pages[] = $this->get('/board')->assertOk()->getContent();
        $pages[] = $this->get('/board/settings')->assertOk()->getContent();

        foreach ($pages as $html) {
            $text = strip_tags(preg_replace('#<script\b.*?</script>#is', '', $html));
            $this->assertStringNotContainsString('Hub', $text);
            $this->assertStringNotContainsString('HUB_', $html);
            $this->assertStringNotContainsString('nothing-to-do anmelden', $text);
            $this->assertStringNotContainsString('data-hub-', $html);
            $this->assertStringNotContainsString('data-family-apps', $html);
        }
        $this->assertNull(Hub::emit('deadline', 1, ['title' => 'x', 'start' => '2026-11-10'], user: $this->user));
    }

    // ---- §3 sign-in and accounts -------------------------------------------------------------

    public function test_with_a_hub_login_and_registration_offer_the_hub_button_and_settings_offer_connect(): void
    {
        $this->hub();

        $this->get('/login')->assertOk()->assertSee('Mit nothing-to-do hub anmelden');
        $this->get('/register')->assertOk()->assertSee('Mit nothing-to-do hub anmelden');
        $this->actingAs($this->user)->get('/board/settings')->assertOk()
            ->assertSee('Mit nothing-to-do hub verbinden')
            ->assertDontSee('Verknüpfungen im Hub verwalten');
    }

    public function test_a_hub_login_never_takes_over_an_account_by_its_email(): void
    {
        $this->hub();
        $hubUser = (new SocialiteUser)->map(['id' => 'hub-attacker', 'name' => 'X', 'email' => 'LEA@example.test', 'user' => ['email_verified' => true]]);

        try {
            HubAccounts::signIn($hubUser);
            $this->fail('The account was taken over by its email');
        } catch (AccountConflict) {
        }

        $this->assertNull($this->user->fresh()->hub_sub);
    }

    public function test_a_hub_login_without_an_account_creates_one_without_a_known_password(): void
    {
        $this->hub();
        $hubUser = (new SocialiteUser)->map(['id' => 'hub-new', 'name' => 'Mia', 'email' => 'mia@example.test', 'user' => ['email_verified' => true]]);

        $user = HubAccounts::signIn($hubUser);

        $this->assertSame('mia@example.test', $user->email);
        $this->assertSame('hub-new', $user->hub_sub);
        $this->assertFalse(HubAccounts::hasLocalPassword($user));
    }

    public function test_disconnect_needs_an_own_password_and_set_password_gives_one(): void
    {
        $this->hub();
        $hubOnly = User::factory()->create(['email' => 'mia@example.test']);
        $hubOnly->forceFill(['hub_sub' => 'hub-mia', 'hub_password_unset' => true])->save();
        $this->actingAs($hubOnly);

        $this->get('/board/settings')->assertOk()->assertSee(__('hub-client::messages.needs_password'))->assertSee(__('family.account.set_password'));
        $this->post(route('hub-client.disconnect'), ['return' => '/board/settings'])->assertRedirect();
        $this->assertSame('hub-mia', $hubOnly->fresh()->hub_sub, 'no password: stays connected');

        Livewire::test(AccountSettings::class)
            ->set('password', 'kurz')->set('password_confirmation', 'kurz')->call('setPassword')->assertHasErrors('password')
            ->set('password', 'ein-langes-Passwort-2026')->set('password_confirmation', 'ein-langes-Passwort-2026')->call('setPassword')
            ->assertHasNoErrors()->assertSet('message', __('family.account.password_saved'));

        $this->assertTrue(HubAccounts::hasLocalPassword($hubOnly->fresh()));
        $this->post(route('hub-client.disconnect'), ['return' => '/board/settings'])->assertRedirect();
        $this->assertNull($hubOnly->fresh()->hub_sub);
    }

    public function test_a_hub_only_account_sets_its_password_on_the_profile_without_an_old_one_and_deletes_with_its_email(): void
    {
        $hubOnly = User::factory()->create(['email' => 'mia@example.test']);
        $hubOnly->forceFill(['hub_sub' => 'hub-mia', 'hub_password_unset' => true])->save();
        $this->actingAs($hubOnly);

        $this->put(route('password.update'), ['password' => 'ein-langes-Passwort-2026', 'password_confirmation' => 'ein-langes-Passwort-2026'])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('ein-langes-Passwort-2026', $hubOnly->fresh()->password));

        $other = User::factory()->create(['email' => 'nina@example.test']);
        $other->forceFill(['hub_sub' => 'hub-nina', 'hub_password_unset' => true])->save();
        $this->actingAs($other);
        $this->delete(route('profile.destroy'), ['email' => 'falsch@example.test'])->assertSessionHasErrorsIn('userDeletion', 'email');
        $this->assertNotNull($other->fresh());
        $this->delete(route('profile.destroy'), ['email' => 'NINA@example.test'])->assertRedirect('/');
        $this->assertNull(User::find($other->id));
    }

    // ---- §5 logout ---------------------------------------------------------------------------

    public function test_logout_of_a_password_session_never_goes_to_the_hub(): void
    {
        $this->hub();
        $this->actingAs($this->user)->post(route('logout'))->assertRedirect('/');
    }

    public function test_logout_of_a_hub_session_goes_to_the_hub_or_says_you_are_signed_out(): void
    {
        $this->hub();
        Hub::partialMock()->shouldReceive('logoutUrl')->once()->andReturn(self::HUB.'/oauth/logout?client_id=ntd-client');
        $this->actingAs($this->user)->withSession(['hub-client.sso' => true])->post(route('logout'))
            ->assertRedirect(self::HUB.'/oauth/logout?client_id=ntd-client');
    }

    public function test_logout_of_a_hub_session_with_the_hub_away_lands_on_the_login(): void
    {
        $this->hub();
        Hub::partialMock()->shouldReceive('logoutUrl')->once()->andReturn(null);
        $this->actingAs($this->user)->withSession(['hub-client.sso' => true])->post(route('logout'))
            ->assertRedirect(route('login'))->assertSessionHas('status', __('family.logout.done'));
    }

    // ---- §6.1 widgets ------------------------------------------------------------------------

    public function test_widgets_answer_only_the_hubs_jwt_for_a_connected_person(): void
    {
        $this->hub();
        $this->connect($this->user);
        $this->task('Vortrag', 'tasks', hard: '2026-11-11');
        $this->task('Brot kaufen', 'todos');

        $this->withToken('ntd_api_plain')->getJson('/api/hub/widgets/deadlines')->assertUnauthorized();
        $this->asHub('hub-unknown')->getJson('/api/hub/widgets/deadlines')->assertForbidden();

        $deadlines = $this->asHub('hub-lea')->getJson('/api/hub/widgets/deadlines')->assertOk()->assertJsonPath('items.0.title', 'Vortrag');
        $this->assertMatchesHubSchema('widget-agenda', $deadlines->json());

        $today = $this->asHub('hub-lea')->getJson('/api/hub/widgets/today')->assertOk()->assertJsonPath('items.0.title', 'Brot kaufen');
        $this->assertMatchesHubSchema('widget-checklist', $today->json());
    }

    public function test_today_ticks_off_and_undoes_and_capture_lands_in_the_inbox(): void
    {
        $this->hub();
        $this->connect($this->user);
        $todo = $this->task('Brot kaufen', 'todos');

        $done = $this->asHub('hub-lea')->putJson("/api/hub/widgets/today/{$todo->id}/done", ['done' => true])->assertOk();
        $this->assertMatchesHubSchema('action-result', $done->json());
        $this->assertTrue($todo->fresh()->is_completed);
        $this->asHub('hub-lea')->getJson('/api/hub/widgets/today')->assertJsonPath('items.0.done', true);
        $this->asHub('hub-lea')->putJson("/api/hub/widgets/today/{$todo->id}/done", ['done' => false])->assertOk();
        $this->assertFalse($todo->fresh()->is_completed);

        $other = Task::forceCreate(['user_id' => User::factory()->create()->id, 'title' => 'Fremd', 'list' => 'todos']);
        $this->asHub('hub-lea')->putJson("/api/hub/widgets/today/{$other->id}/done", ['done' => true])->assertNotFound();

        $this->asHub('hub-lea')->postJson('/api/hub/widgets/capture', ['title' => ''])->assertUnprocessable()->assertJsonValidationErrors('title');
        $this->asHub('hub-lea')->postJson('/api/hub/widgets/capture', ['title' => 'Turnsack mitnehmen'])->assertOk()->assertJsonPath('toast', 'In der Inbox.');
        $this->assertSame('inbox', Task::where('title', 'Turnsack mitnehmen')->sole()->list);
    }

    // ---- §6.2 emitters, snapshot, loop protection, K4 ------------------------------------------

    public function test_a_deadline_is_reported_whole_and_ticked_off_when_done_and_never_for_a_sink_task(): void
    {
        $this->hub();
        $this->connect($this->user);
        Http::fake([self::HUB.'/api/v1/events' => Http::response(['accepted' => 1])]);

        $task = $this->task('Vortrag', 'tasks', hard: '2026-11-11');
        Task::forceCreate(['user_id' => $this->user->id, 'title' => 'Aus der Agenda', 'list' => 'inbox', 'hard_deadline' => '2026-11-12', 'hub_link_id' => 'lnk_1']);

        Http::assertSent(fn ($r) => str_contains($r->body(), '"deadline.upserted"') && str_contains($r->body(), 'deadline/'.$task->id) && str_contains($r->body(), '"hubuser":"hub-lea"'));
        Http::assertNotSent(fn ($r) => str_contains($r->body(), 'Aus der Agenda'));
        $this->assertSame(HubReport::SENT, HubReport::where('subject', "deadline/{$task->id}")->value('status'));

        $task->forceFill(['sort_order' => 9])->save();
        Http::assertSentCount(1); // nothing the hub sees changed

        // SDK 0.3 (round 2, ".done: yes"): a finished deadline stays in the hub, ticked off.
        $task->forceFill(['is_completed' => true, 'completed_at' => now()])->save();
        Http::assertSent(fn ($r) => str_contains($r->body(), '"deadline.upserted"') && str_contains($r->body(), '"done":true'));
        Http::assertNotSent(fn ($r) => str_contains($r->body(), '"deadline.deleted"'));
    }

    public function test_with_sdk_0_3_a_finished_deadline_stays_in_the_hub_ticked_off(): void
    {
        // Round 2 (Niels 2026-12-18, ".done: yes"). The installed SDK decides: its dated-item must know `done`.
        $this->assertSame(
            isset(json_decode((string) file_get_contents(\NothingToDo\HubClient\Protocol::schemas().'/shape-dated-item.json'), true)['properties']['done']),
            HubShapes::sendsDone(),
        );

        HubShapes::$doneFieldOverride = true;
        try {
            $this->hub();
            $this->connect($this->user);
            Http::fake([self::HUB.'/api/v1/events' => Http::response(['accepted' => 1])]);

            $task = $this->task('Vortrag', 'tasks', hard: '2026-11-11');
            Http::assertSent(fn ($r) => str_contains($r->body(), '"deadline.upserted"') && str_contains($r->body(), '"done":false'));

            $task->forceFill(['is_completed' => true, 'completed_at' => now()])->save();
            Http::assertSent(fn ($r) => str_contains($r->body(), '"deadline.upserted"') && str_contains($r->body(), '"done":true'));
            Http::assertNotSent(fn ($r) => str_contains($r->body(), '"deadline.deleted"'));

            $task->forceFill(['is_completed' => false, 'completed_at' => null])->save();
            Http::assertSentCount(3); // open, done, open again

            $task->delete();
            Http::assertSent(fn ($r) => str_contains($r->body(), '"deadline.deleted"'));
        } finally {
            HubShapes::$doneFieldOverride = null;
        }
    }

    public function test_blocks_of_the_week_plan_go_out_with_colour_and_the_snapshot_matches_the_schemas(): void
    {
        $this->hub();
        $this->connect($this->user);
        Http::fake([self::HUB.'/api/v1/events' => Http::response(['accepted' => 1])]);

        $deep = EventCategory::factory()->for($this->user)->pomodoro()->create(['name' => 'Deep work', 'color' => 'forest']);
        (new WeekPlanEditor)->addRepeating($this->user, [1, 2, 3, 4, 5], '19:30', '21:30', $deep->id);

        Http::assertSent(fn ($r) => str_contains($r->body(), '"block.upserted"') && str_contains($r->body(), '#1F6B3B'));

        $this->task('Vortrag', 'tasks', hard: '2026-11-11');
        foreach (['deadline', 'block'] as $resource) {
            $snapshot = $this->asHub('hub-lea')->getJson("/api/hub/resources/{$resource}")->assertOk();
            $this->assertMatchesHubSchema('snapshot', $snapshot->json());
            $this->assertNotEmpty($snapshot->json('items'));
            foreach ($snapshot->json('items') as $item) {
                $this->assertMatchesHubSchema('shape-dated-item', $item['data']);
            }
        }
    }

    public function test_a_refused_report_shows_in_the_settings_and_send_again_sends_it(): void
    {
        $this->hub();
        $this->connect($this->user);
        Http::fake([self::HUB.'/api/v1/events' => Http::sequence()->push(['message' => 'no'], 422)->push(['accepted' => 1])]);

        $task = $this->task('Vortrag', 'tasks', hard: '2026-11-11');
        $this->assertSame(HubReport::FAILED, HubReport::where('subject', "deadline/{$task->id}")->value('status'));

        $this->actingAs($this->user)->get('/board/settings')->assertSee(__('family.account.failed_title'))->assertSee(__('family.account.retry'));
        Livewire::test(AccountSettings::class)->call('retry')->assertSet('message', __('family.account.retried'));

        $this->assertSame(HubReport::SENT, HubReport::where('subject', "deadline/{$task->id}")->value('status'));
    }

    public function test_the_manifest_matches_the_family_example(): void
    {
        $this->hub();
        $manifest = $this->getJson('/.well-known/nothing-to-do.json')->assertOk()->json();
        $this->assertMatchesHubSchema('manifest', $manifest);

        $dir = $this->hubSchemaDirectory();
        $example = json_decode((string) file_get_contents(dirname($dir).'/examples/nothing-to-do.manifest.json'), true);
        // Hub family run (2026-12-17): the app is ahead of the family example: the `open` checklist, the deadline at
        // capture and the glossary words („Deadlines“, „In die Inbox“). The example's widgets are all still there,
        // and every event keeps its resource, shape and kinds.
        $this->assertSame([], array_values(array_diff(array_column($example['widgets'], 'id'), array_column($manifest['widgets'], 'id'))));
        $this->assertContains('open', array_column($manifest['widgets'], 'id'));
        $keys = fn (array $events) => array_map(fn ($e) => array_intersect_key($e, ['resource' => 1, 'shape' => 1, 'kinds' => 1, 'snapshot' => 1]), $events);
        $this->assertSame($keys($example['events']['emits']), $keys($manifest['events']['emits']));
        // Both sinks, the second step (`appointments`, link 7) included since it is built.
        $this->assertSame(['inbox', 'appointments'], array_column($manifest['events']['accepts'], 'sink'));
        $sinkKeys = fn (array $sinks) => array_map(fn ($a) => array_intersect_key($a, ['sink' => 1, 'shape' => 1, 'kinds' => 1, 'url' => 1]), $sinks);
        $this->assertSame($sinkKeys($example['events']['accepts']), $sinkKeys($manifest['events']['accepts']), 'labels follow the glossary („Inbox“)');
        $this->assertContains(url('/auth/hub/callback'), $manifest['auth']['redirect_uris']);
    }

    // ---- §6.2 the inbox sink ---------------------------------------------------------------------

    public function test_the_inbox_sink_is_idempotent_keeps_the_thread_closes_and_deletes(): void
    {
        $this->hub();
        $this->connect($this->user);
        Http::fake();

        $event = fn (array $data, ?string $sub = 'hub-lea') => array_filter([
            'specversion' => '1.0', 'id' => 'evt_'.uniqid(), 'type' => 'homework.upserted', 'source' => 'http://agenda.test',
            'hubuser' => $sub, 'hubsourcename' => 'Agenda', 'hubsourcecolor' => '#0B6F79', 'data' => $data,
        ]);

        $this->sink('PUT', 'lnk_7', $event(['title' => 'Mathe S. 42', 'due' => '2026-11-12', 'notes' => 'Aufgaben 1–4', 'url' => 'http://agenda.test/e/7']))->assertNoContent();
        $this->sink('PUT', 'lnk_7', $event(['title' => 'Mathe S. 42 und 43', 'due' => '2026-11-12']))->assertNoContent();

        $task = Task::where('hub_link_id', 'lnk_7')->sole();
        $this->assertSame('Mathe S. 42 und 43', $task->title);
        $this->assertSame('inbox', $task->list);
        $this->assertSame('2026-11-12', $task->soft_deadline->toDateString());
        $this->assertSame('Agenda', $task->hub_source_name);
        Http::assertNothingSent(); // loop protection: never reported back

        $this->actingAs($this->user)->get('/board')->assertSee('↳ aus Agenda');

        $this->sink('PUT', 'lnk_7', $event(['title' => 'Mathe S. 42 und 43', 'done' => true]))->assertNoContent();
        $this->assertTrue($task->fresh()->is_completed);

        $this->sink('PUT', 'lnk_8', $event(['title' => 'Ohne Person'], null))->assertUnprocessable();
        $this->sink('PUT', 'lnk_9', $event(['title' => str_repeat('x', 201)]))->assertUnprocessable();

        $this->sink('DELETE', 'lnk_7', $event(['title' => 'x']))->assertNoContent();
        $this->assertSoftDeleted($task);
    }

    public function test_level_two_never_reports_a_person_who_is_not_connected(): void
    {
        $this->hub();
        config(['hub-client.client_id' => null]); // level 2: no sign-in, the SDK would report everyone
        Http::fake([self::HUB.'/api/v1/events' => Http::response(['accepted' => 1])]);

        $this->task('Vortrag', 'tasks', hard: '2026-11-11');

        Http::assertNothingSent();
        $this->assertSame(0, HubReport::count());
    }

    public function test_a_link_id_that_does_not_fit_is_refused(): void
    {
        $this->hub();
        $this->connect($this->user);
        $event = ['specversion' => '1.0', 'id' => 'evt_x', 'type' => 'homework.upserted', 'source' => 'http://agenda.test', 'hubuser' => 'hub-lea', 'data' => ['title' => 'x']];

        $this->sink('PUT', str_repeat('a', 101), $event)->assertUnprocessable();
        $this->assertSame(0, Task::count());
    }

    public function test_an_unsigned_delivery_is_refused(): void
    {
        $this->hub();
        $this->putJson('/api/hub/sinks/inbox/lnk_1', ['data' => ['title' => 'x'], 'hubuser' => 'hub-lea'])->assertUnauthorized();
    }

    private function sink(string $method, string $linkId, array $event)
    {
        $body = json_encode($event);
        $id = 'msg_'.uniqid();
        $time = (string) time();

        return $this->call($method, "/api/hub/sinks/inbox/{$linkId}", [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_WEBHOOK_ID' => $id,
            'HTTP_WEBHOOK_TIMESTAMP' => $time,
            'HTTP_WEBHOOK_SIGNATURE' => WebhookSignature::sign((string) config('hub-client.webhook_secret'), $id, $time, $body),
        ], $body);
    }

    // ---- Hub persona review, „Für die App-Sessions“ (2026-12-17) ------------------------------

    public function test_widget_cards_link_to_their_entry_and_say_the_deadline_like_the_app(): void
    {
        $this->hub();
        $this->connect($this->user);
        $hard = $this->task('Vortrag', 'tasks', hard: '2026-11-11');
        $soft = Task::forceCreate(['user_id' => $this->user->id, 'title' => 'Lesen', 'list' => 'todos', 'soft_deadline' => '2026-11-12', 'board_position' => 2]);

        $items = $this->asHub('hub-lea')->getJson('/api/hub/widgets/deadlines')->assertOk()->json('items');
        $this->assertSame('muss bis Mi · Tasks', $items[0]['subtitle']);
        $this->assertSame('wäre schön bis Do · To-Dos', $items[1]['subtitle']);
        $this->assertSame(url('/board?item='.$hard->id), $items[0]['href']);
        $this->assertSame(url('/board?item='.$soft->id), $items[1]['href']);
        $brot = $this->task('Brot kaufen', 'todos');
        $today = collect($this->asHub('hub-lea')->getJson('/api/hub/widgets/today')->json('items'))->firstWhere('title', 'Brot kaufen');
        $this->assertSame(url('/board?item='.$brot->id), $today['href']);

        // The link opens the board with that entry's sheet.
        Livewire::withQueryParams(['item' => (string) $hard->id])->actingAs($this->user)->test(\App\Livewire\Shell\ItemEditor::class)
            ->assertSet('open', true)->assertSet('taskId', $hard->id);
    }

    public function test_the_konto_card_is_honest_when_the_hub_no_longer_knows_the_connection(): void
    {
        $this->hub();
        $this->connect($this->user);

        $known = false;
        Http::fake([self::HUB.'/api/v1/launcher*' => function () use (&$known) {
            return $known ? Http::response(['apps' => []]) : Http::response(['message' => 'unknown'], 404);
        }]);
        $this->actingAs($this->user)->get('/board/settings')->assertOk()
            ->assertSee('data-hub-status="gone"', false)
            ->assertSee('Der nothing-to-do hub kennt diese Verbindung nicht mehr.')
            ->assertDontSee('Verbunden mit dem nothing-to-do hub.');

        // „gone“ is not cached: once the hub knows it again, the card says so at once.
        $known = true;
        $this->actingAs($this->user)->get('/board/settings')->assertSee('data-hub-status="ok"', false)->assertSee('Verbunden mit dem nothing-to-do hub.');
    }

    public function test_an_unreachable_hub_is_not_called_connected_or_gone(): void
    {
        $this->hub();
        $this->connect($this->user);
        Http::fake([self::HUB.'/api/v1/launcher*' => Http::response('down', 503)]);

        $this->actingAs($this->user)->get('/board/settings')->assertOk()
            ->assertSee('data-hub-status="unreachable"', false)
            ->assertSee('Der nothing-to-do hub ist gerade nicht erreichbar');
    }

    // ---- Hub family run (2026-12-17) ----------------------------------------------------------

    public function test_open_to_dos_can_be_ticked_off_in_the_hub(): void
    {
        $this->hub();
        $this->connect($this->user);
        $inbox = $this->task('Gedanke', 'inbox');
        $todo = $this->task('Brot kaufen', 'todos');
        $this->task('Bericht', 'tasks');

        $open = $this->asHub('hub-lea')->getJson('/api/hub/widgets/open')->assertOk();
        $this->assertMatchesHubSchema('widget-checklist', $open->json());
        $this->assertSame(['Gedanke', 'Brot kaufen'], array_column($open->json('items'), 'title'), 'Inbox first, then the To-Dos; no Tasks');
        $this->assertSame(['Inbox', 'To-Do'], array_column($open->json('items'), 'meta'));

        $this->asHub('hub-lea')->putJson("/api/hub/widgets/open/{$todo->id}/done", ['done' => true])->assertOk()->assertJsonPath('refresh', ['today', 'deadlines', 'open']);
        $this->assertTrue($todo->fresh()->is_completed);
        $this->assertSame(['Gedanke'], array_column($this->asHub('hub-lea')->getJson('/api/hub/widgets/open')->json('items'), 'title'));
        $this->assertNotNull($inbox->fresh());
    }

    public function test_the_deadlines_card_looks_two_weeks_ahead_and_capture_takes_a_deadline(): void
    {
        $this->hub();
        $this->connect($this->user);
        $this->task('In acht Tagen', 'tasks', hard: '2026-11-17');

        $this->assertSame(['In acht Tagen'], array_column($this->asHub('hub-lea')->getJson('/api/hub/widgets/deadlines')->json('items'), 'title'));

        $this->asHub('hub-lea')->postJson('/api/hub/widgets/capture', ['title' => 'Steuern', 'due' => '2026-11-13', 'due_kind' => 'soft'])
            ->assertOk()->assertJsonPath('toast', 'In der Inbox. Wäre schön bis Freitag.');
        $this->assertSame('2026-11-13', Task::where('title', 'Steuern')->sole()->soft_deadline->toDateString());
        $this->asHub('hub-lea')->postJson('/api/hub/widgets/capture', ['title' => 'Alt', 'due' => '2026-11-01'])->assertUnprocessable();

        $manifest = $this->getJson('/.well-known/nothing-to-do.json')->json();
        $deadlines = collect($manifest['widgets'])->firstWhere('id', 'deadlines');
        $this->assertSame('/board?due=1', $deadlines['link']);
        $capture = collect($manifest['widgets'])->firstWhere('id', 'capture');
        $this->assertSame('In die Inbox', $capture['actions']['submit']['label']);
        $this->assertSame(['title', 'due', 'due_kind'], array_column($capture['actions']['submit']['fields'], 'name'));

        // The link opens „Demnächst fällig“ right away.
        Livewire::withQueryParams(['due' => '1'])->actingAs($this->user)->test(\App\Livewire\Shell\Board::class)->assertSet('dueOpen', true);
    }

    private function task(string $title, string $list, ?string $hard = null): Task
    {
        return Task::forceCreate(['user_id' => $this->user->id, 'title' => $title, 'list' => $list, 'hard_deadline' => $hard, 'board_position' => 1]);
    }
}
