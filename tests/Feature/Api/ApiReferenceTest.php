<?php

namespace Tests\Feature\Api;

use App\Support\ApiReference;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * The reference page lists every REST endpoint. This keeps it honest: a route added
 * without an entry in ApiReference (or an entry whose route is gone) fails here.
 */
class ApiReferenceTest extends TestCase
{
    /** "GET /tasks/{task}" and "GET /tasks/{id}" are the same endpoint. */
    private function normalise(string $signature): string
    {
        return preg_replace('/\{[^}]+\}/', '{}', $signature);
    }

    public function test_every_registered_api_route_is_documented_and_every_entry_has_a_route(): void
    {
        $registered = collect(Route::getRoutes()->getRoutes())
            // `api/hub/*` (step family) is called by the nothing-to-do hub with its own tokens, not by people with an API token:
            // it is the hub protocol (docs/steps/family.md), not part of this reference.
            ->filter(fn ($route) => str_starts_with($route->uri(), 'api/') && $route->uri() !== 'api/mcp' && ! str_starts_with($route->uri(), 'api/hub/'))
            ->flatMap(fn ($route) => collect($route->methods())
                ->reject(fn (string $method) => $method === 'HEAD')
                ->map(fn (string $method) => $method.' /'.substr($route->uri(), 4)))
            ->map(fn (string $signature) => $this->normalise($signature))
            ->sort()->values()->all();

        $documented = collect(ApiReference::signatures())
            ->map(fn (string $signature) => $this->normalise($signature))
            ->sort()->values()->all();

        $this->assertSame([], array_values(array_diff($registered, $documented)), 'Routes missing in ApiReference.');
        $this->assertSame([], array_values(array_diff($documented, $registered)), 'ApiReference entries without a route.');
    }

    public function test_no_endpoint_is_listed_twice(): void
    {
        $signatures = ApiReference::signatures();

        $this->assertSame(array_values(array_unique($signatures)), $signatures);
    }

    public function test_every_example_body_only_uses_documented_fields(): void
    {
        foreach (ApiReference::groups() as $group) {
            foreach ($group['endpoints'] as $endpoint) {
                if ($endpoint['body'] === null) {
                    continue;
                }

                $fields = array_column($endpoint['params'], 'name');

                foreach (array_keys($endpoint['body']) as $key) {
                    $this->assertContains($key, $fields, "{$endpoint['method']} {$endpoint['path']}: example body uses undocumented field {$key}.");
                }
            }
        }
    }

    public function test_every_endpoint_has_a_summary_and_a_known_method(): void
    {
        foreach (ApiReference::groups() as $group) {
            $this->assertNotSame('', $group['label']);

            foreach ($group['endpoints'] as $endpoint) {
                $this->assertContains($endpoint['method'], ['GET', 'POST', 'PUT', 'PATCH', 'DELETE']);
                $this->assertStringStartsWith('/', $endpoint['path']);
                $this->assertNotSame('', $endpoint['summary'], "{$endpoint['path']} needs a summary.");
            }
        }
    }

    public function test_curl_for_a_read_has_no_method_flag_and_no_body(): void
    {
        $curl = ApiReference::curl(['method' => 'GET', 'path' => '/tasks/{id}', 'body' => null, 'example_path' => null], 'https://example.test/api');

        $this->assertStringStartsWith("curl 'https://example.test/api/tasks/42'", $curl);
        $this->assertStringContainsString('Authorization: Bearer DEIN_TOKEN', $curl);
        $this->assertStringNotContainsString('-X', $curl);
        $this->assertStringNotContainsString('-d', $curl);
    }

    public function test_curl_for_a_write_carries_the_json_body_and_content_type(): void
    {
        $curl = ApiReference::curl(['method' => 'PATCH', 'path' => '/tasks/{id}', 'body' => ['title' => "Kompass d'or"], 'example_path' => null], 'https://example.test/api');

        $this->assertStringStartsWith("curl -X PATCH 'https://example.test/api/tasks/42'", $curl);
        $this->assertStringContainsString('Content-Type: application/json', $curl);
        // A single quote inside the body must not end the shell string.
        $this->assertStringContainsString("-d '{\"title\":\"Kompass d'\''or\"}'", $curl);
    }

    public function test_curl_uses_the_example_path_when_the_endpoint_names_one(): void
    {
        $curl = ApiReference::curl(['method' => 'POST', 'path' => '/session/{action}', 'body' => null, 'example_path' => '/session/start'], 'https://example.test/api');

        $this->assertStringContainsString("/api/session/start'", $curl);
    }
}
