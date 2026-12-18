<?php

namespace Tests\Feature\Refactor;

use App\Support\HelpGlossaryUpdate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Round 2 (Niels 2026-12-18, "help-center: yes update them"): the data migration that puts the Hilfe-Center articles
 * into the glossary words never overwrites an admin's edit, says what it skipped and can be undone.
 */
class HelpGlossaryTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, list<array{0: string, 1: string}>> */
    private function data(): array
    {
        return require database_path('data/help-glossary-2026-12-18.php');
    }

    private function article(string $slug, string $content): int
    {
        $category = DB::table('help_categories')->insertGetId(['name' => 'Test '.$slug, 'created_at' => now(), 'updated_at' => now()]);

        return DB::table('help_articles')->insertGetId([
            'title' => $slug, 'slug' => $slug, 'content' => $content, 'help_category_id' => $category,
            'is_published' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function shipped(array $pairs): string
    {
        return "Einleitung.\n\n".implode("\n\nDazwischen etwas.\n\n", array_column($pairs, 0))."\n\nSchluss.";
    }

    public function test_the_new_phrases_speak_the_glossary_and_each_change_can_be_undone(): void
    {
        $retired = ['/Sitzung/u', '/Arbeitsblock|Arbeitsblöcke/u', '/Arbeitszeit/u', '/Pomodoro(?!-Rhythmus)/u', '/Frist/u', '/Eingang/u', '/Abschalten/u', '/To-do/u', '/(?<!nothing-to-do )\bHub\b/u', '/Fokus-Timer|Todo-List/u'];

        foreach ($this->data() as $slug => $pairs) {
            $this->assertNotEmpty($pairs, $slug);
            foreach ($pairs as [$shipped, $glossary]) {
                foreach ($retired as $pattern) {
                    $this->assertDoesNotMatchRegularExpression($pattern, $glossary, "{$slug}: {$glossary}");
                }
                foreach ($pairs as [$other]) {
                    $this->assertStringNotContainsString($glossary, $other, "{$slug}: a new phrase must not hide in a shipped one, or down() would undo too much");
                }
            }
        }
    }

    public function test_up_changes_untouched_articles_skips_edited_ones_and_down_restores(): void
    {
        $data = $this->data();
        $ids = [];
        foreach ($data as $slug => $pairs) {
            $ids[$slug] = $this->article($slug, $this->shipped($pairs));
        }

        // An admin rewrote one sentence of the API article: that article is left alone.
        $edited = 'die-api-automationen-und-apple-kurzbefehle';
        $mine = str_replace('den Fokus-Timer starten oder die Anzahl', 'eine Session starten (meine Fassung) oder die Anzahl', $this->shipped($data[$edited]));
        DB::table('help_articles')->where('id', $ids[$edited])->update(['content' => $mine]);

        $report = HelpGlossaryUpdate::run($data + ['gibt-es-nicht' => [['a', 'b']]]);

        $this->assertSame(['die-api-automationen-und-apple-kurzbefehle' => 'edited by an admin', 'gibt-es-nicht' => 'not there'], $report['skipped']);
        $this->assertCount(count($data) - 1, $report['changed']);
        $this->assertSame($mine, DB::table('help_articles')->where('id', $ids[$edited])->value('content'), 'an admin edit is never overwritten');

        $welcome = DB::table('help_articles')->where('slug', 'willkommen-bei-nothing-to-do')->value('content');
        $this->assertStringContainsString('Mehrere davon passen in eine einzige Session.', $welcome);
        $this->assertStringContainsString("Einleitung.\n\n", $welcome, 'everything around the phrases stays');
        $this->assertStringContainsString('skipped 2 [die-api-automationen-und-apple-kurzbefehle (edited by an admin), gibt-es-nicht (not there)]', HelpGlossaryUpdate::describe($report));

        // Twice is harmless.
        $again = HelpGlossaryUpdate::run($data);
        $this->assertSame([], $again['changed']);
        $this->assertSame('already done', $again['skipped']['willkommen-bei-nothing-to-do']);

        // down(): the shipped words come back, the edited article still keeps the admin's words.
        HelpGlossaryUpdate::run($data, reverse: true);
        foreach ($data as $slug => $pairs) {
            $expected = $slug === $edited ? $mine : $this->shipped($pairs);
            $this->assertSame($expected, DB::table('help_articles')->where('id', $ids[$slug])->value('content'), $slug);
        }
    }

    public function test_the_migration_runs_on_an_empty_hilfe_center(): void
    {
        $migration = require database_path('migrations/2026_12_18_000002_update_help_articles_to_the_glossary.php');
        $migration->up();
        $migration->down();
        $this->assertSame(0, DB::table('help_articles')->count());
    }
}
