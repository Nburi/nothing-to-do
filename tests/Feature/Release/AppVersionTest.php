<?php

namespace Tests\Feature\Release;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Global rule 9: the app has a version in the format r.f.h_b, shown quietly in the settings. */
class AppVersionTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_version_follows_the_release_feature_hotfix_build_format(): void
    {
        $this->assertMatchesRegularExpression('/^\d+\.\d+\.\d+(_\d+)?$/', config('app.version'));
    }

    public function test_the_settings_show_the_version(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('shell.settings'))
            ->assertOk()
            ->assertSee('Version '.config('app.version'));
    }

    public function test_the_version_is_in_english_too(): void
    {
        $user = User::factory()->create(['locale' => 'en']);

        $this->actingAs($user)
            ->get(route('shell.settings'))
            ->assertOk()
            ->assertSee('Version '.config('app.version'));
    }

    public function test_the_changelog_names_the_current_version(): void
    {
        $this->assertStringContainsString(
            '## '.config('app.version'),
            file_get_contents(base_path('CHANGELOG.md')),
            'Bump the version in config/app.php and CHANGELOG.md together (docs/VERSIONING.md).'
        );
    }
}
