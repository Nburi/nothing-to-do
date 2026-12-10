<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\ApiReference;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ApiDocsPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/docs/api')->assertRedirect('/login');
    }

    public function test_an_authenticated_user_can_view_the_api_docs(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/docs/api')
            ->assertOk()
            ->assertSee('API-Dokumentation')
            ->assertSee('/tasks', false);
    }

    public function test_the_page_shows_the_base_url_the_guide_and_the_shortcut_example(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/docs/api')
            ->assertOk()
            ->assertSee(url('/api'), false)
            ->assertSee('Deine erste Anfrage')
            ->assertSee('Kurzbefehl für die Inbox')
            ->assertSee('Inhalte von URL abrufen')
            ->assertSee(url('/api/capture'), false);
    }

    public function test_every_documented_endpoint_is_on_the_page_with_its_method(): void
    {
        $user = User::factory()->create();

        $html = $this->actingAs($user)->get('/docs/api')->assertOk()->getContent();

        foreach (ApiReference::groups() as $group) {
            $this->assertStringContainsString('id="api-'.$group['id'].'"', $html);

            foreach ($group['endpoints'] as $endpoint) {
                $this->assertStringContainsString(e($endpoint['path']), $html, "{$endpoint['method']} {$endpoint['path']} is missing on the page.");
            }
        }
    }

    public function test_the_page_renders_as_a_livewire_page_in_the_new_shell(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(\App\Livewire\Shell\ApiDocs::class)
            ->assertOk()
            ->assertSee('Alle Endpunkte');
    }

    public function test_the_settings_of_the_new_app_link_to_the_docs(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('shell.settings'))
            ->assertOk()
            ->assertSee(route('docs.api'), false)
            ->assertSee(__('shell.settings.api_open'));
    }
}
