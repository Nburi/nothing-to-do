<?php

namespace Tests\Feature\Refactor;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * TEST_NOTES item 2: on the phone the page title sits in the header row (no "nothing-to-do" bar plus a
 * separate title block), so the content starts higher. Each page renders the Stapel header with its title.
 */
class StapelHeadTest extends TestCase
{
    use RefreshDatabase;

    public static function pages(): array
    {
        return [
            'ideas' => ['shell.ideas', 'Ideen'],
            'projects' => ['shell.projects', 'Projekte'],
            'settings' => ['shell.settings', 'Einstellungen'],
        ];
    }

    #[DataProvider('pages')]
    public function test_the_phone_header_carries_the_page_title(string $route, string $title): void
    {
        app()->setLocale('de');
        $user = User::factory()->create();

        $html = $this->actingAs($user)->get(route($route))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<h1[^>]*data-stapel-title>\s*'.preg_quote($title, '/').'\s*<\/h1>/', $html);
        $this->assertStringNotContainsString('nothing-to-do</span>', $html);
    }
}
