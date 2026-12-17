<?php

namespace Tests\Feature\Hub;

use App\Livewire\Shell\Week;
use App\Models\EventCategory;
use App\Models\ScheduleEvent;
use App\Models\User;
use App\Planning\SlotCalculator;
use App\Services\Planning\WeekPlanEditor;
use App\Services\Planning\WeekPlanReader;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use NothingToDo\HubClient\HubClientServiceProvider;
use NothingToDo\HubClient\WebhookSignature;
use Tests\Feature\Hub\Concerns\AssertsHubSchemas;
use Tests\Feature\Hub\Concerns\InteractsWithHub;
use Tests\TestCase;

/**
 * The `appointments` sink (docs/family.md 6.2, link 7, the second step; docs/steps/family.md › Termine aus dem
 * Kalender): appointments from the Kalender become read-only Termine of the week plan that count for planning.
 *
 * Week plan Mon–Fri: Deep work (pomodoro) 19:30–21:30, Zurich. Monday 9 November 2026, 18:00.
 */
class AppointmentsSinkTest extends TestCase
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
        $this->user = User::factory()->create(['email' => 'luca@example.test', 'timezone_offset' => 1, 'timezone_auto_dst' => true, 'hub_sub' => 'hub-luca']);
        $deep = EventCategory::factory()->for($this->user)->pomodoro()->create(['name' => 'Deep work', 'color' => 'forest']);
        (new WeekPlanEditor)->addRepeating($this->user, [1, 2, 3, 4, 5], '19:30', '21:30', $deep->id);

        config([
            'hub-client.url' => self::HUB,
            'hub-client.app_id' => 'nothing-to-do',
            'hub-client.client_id' => 'ntd-client',
            'hub-client.client_secret' => 'secret',
            'hub-client.app_token' => 'ntd_app_test',
            'hub-client.webhook_secret' => 'whsec_'.base64_encode(str_repeat('k', 32)),
        ]);
        (new HubClientServiceProvider(app()))->boot(app('router'));
        app('router')->getRoutes()->refreshNameLookups();
        Http::fake([self::HUB.'/api/v1/events' => Http::response(['accepted' => 1])]);
    }

    private function event(array $data, ?string $sub = 'hub-luca'): array
    {
        return array_filter([
            'specversion' => '1.0', 'id' => 'evt_'.uniqid(), 'type' => 'appointment.upserted', 'source' => 'http://kalender.test',
            'hubuser' => $sub, 'hubsourcename' => 'Kalender', 'hubsourcecolor' => '#3B5BDB', 'data' => $data,
        ]);
    }

    private function sink(string $method, string $linkId, array $event)
    {
        $body = json_encode($event);
        $id = 'msg_'.uniqid();
        $time = (string) time();

        return $this->call($method, "/api/hub/sinks/appointments/{$linkId}", [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_WEBHOOK_ID' => $id,
            'HTTP_WEBHOOK_TIMESTAMP' => $time,
            'HTTP_WEBHOOK_SIGNATURE' => WebhookSignature::sign((string) config('hub-client.webhook_secret'), $id, $time, $body),
        ], $body);
    }

    private function dentist(array $extra = []): array
    {
        return array_merge([
            'title' => 'Zahnarzt', 'start' => '2026-11-10T19:00:00Z', 'end' => '2026-11-10T19:30:00Z', 'kind' => 'event',
            'buffer_before_minutes' => 15, 'buffer_after_minutes' => 10, 'location' => 'Bahnhofstrasse 1', 'url' => 'http://kalender.test/a/12',
        ], $extra);
    }

    public function test_an_appointment_becomes_a_read_only_termin_in_the_persons_time_and_a_repeat_updates_it(): void
    {
        $this->assertMatchesHubSchema('shape-dated-item', $this->dentist());

        $this->sink('PUT', 'lnk_a1', $this->event($this->dentist()))->assertNoContent();
        $this->sink('PUT', 'lnk_a1', $this->event($this->dentist(['title' => 'Zahnarzt Kontrolle'])))->assertNoContent();

        $row = ScheduleEvent::where('hub_link_id', 'lnk_a1')->sole();
        $this->assertSame('Zahnarzt Kontrolle', $row->title);
        $this->assertSame('2026-11-10', $row->date->toDateString());
        $this->assertSame(['20:00', '20:30'], [$row->start_time, $row->end_time], 'UTC 19:00 is 20:00 in Zurich');
        $this->assertSame([15, 10], [$row->buffer_before, $row->buffer_after]);
        $this->assertNull($row->category_id);
        $this->assertSame(['Kalender', '#3B5BDB', 'http://kalender.test/a/12'], [$row->hub_source_name, $row->hub_source_color, $row->hub_source_url]);
    }

    public function test_it_cuts_the_work_time_it_overlaps_including_its_buffers(): void
    {
        $reader = new WeekPlanReader;
        $slots = fn () => count((new SlotCalculator($reader->categories($this->user)))->slots($reader->blocks($this->user, '2026-11-10', '2026-11-10')['2026-11-10']));
        $before = $slots();

        $this->sink('PUT', 'lnk_a1', $this->event($this->dentist()))->assertNoContent();

        $termin = collect($reader->blocks($this->user, '2026-11-10', '2026-11-10')['2026-11-10'])->firstWhere('categoryId', null);
        $this->assertSame(['19:45', '20:40'], [$termin->start->format('H:i'), $termin->end->format('H:i')], 'busy with the way there and back');
        $this->assertLessThan($before, $slots());
    }

    public function test_it_is_never_reported_back_as_a_block(): void
    {
        $this->sink('PUT', 'lnk_a1', $this->event($this->dentist()))->assertNoContent();

        Http::assertNotSent(fn ($r) => str_contains($r->body(), 'Zahnarzt'));
        $snapshot = $this->asHub('hub-luca')->getJson('/api/hub/resources/block')->assertOk();
        $this->assertNotEmpty($snapshot->json('items'), 'the own blocks still go out');
        $this->assertStringNotContainsString('Zahnarzt', json_encode($snapshot->json()));
    }

    public function test_an_all_day_appointment_takes_no_hours_and_delete_removes_it(): void
    {
        $this->sink('PUT', 'lnk_a2', $this->event(['title' => 'Ferien', 'start' => '2026-11-12', 'all_day' => true]))->assertNoContent();
        $this->assertSame(0, ScheduleEvent::where('hub_link_id', 'lnk_a2')->count());

        $this->sink('PUT', 'lnk_a1', $this->event($this->dentist()))->assertNoContent();
        $this->sink('PUT', 'lnk_a1', $this->event(['title' => 'Zahnarzt', 'start' => '2026-11-10', 'all_day' => true]))->assertNoContent();
        $this->assertSame(0, ScheduleEvent::where('hub_link_id', 'lnk_a1')->count(), 'turned all-day: gone from the hours');

        $this->sink('PUT', 'lnk_a3', $this->event($this->dentist()))->assertNoContent();
        $this->sink('DELETE', 'lnk_a3', $this->event(['title' => 'x']))->assertNoContent();
        $this->assertSame(0, ScheduleEvent::where('hub_link_id', 'lnk_a3')->count());
    }

    public function test_it_is_read_only_in_the_week_plan_and_shows_where_it_comes_from(): void
    {
        $this->sink('PUT', 'lnk_a1', $this->event($this->dentist()))->assertNoContent();
        $row = ScheduleEvent::where('hub_link_id', 'lnk_a1')->sole();

        try {
            (new WeekPlanEditor)->updateOnce($this->user, $row->id, '2026-11-10', '09:00', '10:00', null, 'Anders');
            $this->fail('a hub appointment must not be edited here');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('kommt aus „Kalender“', $e->getMessage());
        }

        Livewire::actingAs($this->user)->test(Week::class)
            ->assertSee('↳ aus Kalender · 20:00–20:30')
            ->call('openBlock', 'once', $row->id, '2026-11-10')
            ->assertSet('form', null)
            ->assertSet('notice', 'Dieser Termin kommt aus „Kalender“. Ändern kannst du ihn dort.')
            ->assertSeeHtml('href="http://kalender.test/a/12"');

        (new WeekPlanEditor)->deleteOnce($this->user, $row->id);
        $this->assertSame(0, ScheduleEvent::where('hub_link_id', 'lnk_a1')->count(), 'hiding it here stays possible');
    }

    public function test_bad_deliveries_are_refused(): void
    {
        $this->sink('PUT', 'lnk_a1', $this->event($this->dentist(['end' => '2026-11-10T18:00:00Z'])))->assertUnprocessable();
        $this->sink('PUT', 'lnk_a1', $this->event($this->dentist(), null))->assertUnprocessable();
        $this->sink('PUT', str_repeat('a', 101), $this->event($this->dentist()))->assertUnprocessable();
        $this->putJson('/api/hub/sinks/appointments/lnk_a1', $this->event($this->dentist()))->assertUnauthorized();
        $this->assertSame(0, ScheduleEvent::whereNotNull('hub_link_id')->count());
    }

    public function test_it_takes_the_kalender_fields_colour_place_and_note_and_shows_them(): void
    {
        $full = $this->dentist(['color' => '#B83A2A', 'description' => 'Karte mitnehmen.']);
        $this->assertMatchesHubSchema('shape-dated-item', $full);

        $this->sink('PUT', 'lnk_a1', $this->event($full))->assertNoContent();
        $row = ScheduleEvent::where('hub_link_id', 'lnk_a1')->sole();
        $this->assertSame(['#B83A2A', 'Bahnhofstrasse 1', 'Karte mitnehmen.'], [$row->hub_color, $row->hub_location, $row->hub_description]);

        Livewire::actingAs($this->user)->test(Week::class)
            ->assertSeeHtml('color-mix(in srgb, #B83A2A')
            ->call('openBlock', 'once', $row->id, '2026-11-10')
            ->assertSee('Ort: Bahnhofstrasse 1')
            ->assertSee('Karte mitnehmen.');

        // Without its own colour the source's colour paints it; a bad colour is refused, not guessed.
        $this->sink('PUT', 'lnk_a1', $this->event($this->dentist()))->assertNoContent();
        $this->assertNull($row->fresh()->hub_color);
        Livewire::actingAs($this->user)->test(Week::class)->assertSeeHtml('color-mix(in srgb, #3B5BDB');
        $this->sink('PUT', 'lnk_a1', $this->event($this->dentist(['color' => 'red'])))->assertUnprocessable();
    }

    public function test_a_date_only_end_is_the_last_day_itself_and_times_without_offset_are_the_persons_time(): void
    {
        $this->sink('PUT', 'lnk_d1', $this->event(['title' => 'Workshop', 'start' => '2026-11-10T14:00:00+01:00', 'end' => '2026-11-10']))->assertNoContent();
        $this->assertSame(['14:00', '24:00'], array_values(ScheduleEvent::where('hub_link_id', 'lnk_d1')->sole()->only(['start_time', 'end_time'])));

        $this->sink('PUT', 'lnk_d2', $this->event(['title' => 'Probe', 'start' => '2026-11-11T18:30:00', 'end' => '2026-11-11T20:00:00']))->assertNoContent();
        $row = ScheduleEvent::where('hub_link_id', 'lnk_d2')->sole();
        $this->assertSame(['2026-11-11', '18:30', '20:00'], [$row->date->toDateString(), $row->start_time, $row->end_time], 'wall-clock time, not UTC');

        $this->sink('PUT', 'lnk_d3', $this->event(['title' => 'Falsch', 'start' => '2026-11-11T18:30:00+01:00', 'end' => '2026-11-10']))->assertUnprocessable();
    }

    public function test_an_old_delivery_without_the_newer_fields_still_works(): void
    {
        $this->sink('PUT', 'lnk_o1', $this->event(['title' => 'Alt', 'start' => '2026-11-10T08:00:00Z']))->assertNoContent();
        $row = ScheduleEvent::where('hub_link_id', 'lnk_o1')->sole();
        $this->assertSame(['09:00', '10:00', 0, 0], [$row->start_time, $row->end_time, $row->buffer_before, $row->buffer_after]);
        $this->assertNull($row->hub_color);
        $this->assertNull($row->hub_location);
    }

    public function test_the_settings_explain_the_new_link(): void
    {
        $this->actingAs($this->user)->get('/board/settings')
            ->assertSee('Termine aus dem Kalender stehen in deinem Wochenplan', false);
    }
}
