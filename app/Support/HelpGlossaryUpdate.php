<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Round 2 (Niels 2026-12-18, "help-center: yes update them"): puts the Hilfe-Center articles into the glossary words
 * (database/data/help-glossary-2026-12-18.php), phrase by phrase.
 *
 * An article changes only while every shipped phrase is still in it: an admin who edited one of those places keeps
 * the edit, and the article is reported as skipped. Text an admin added elsewhere stays as it is. `reverse` puts the
 * shipped phrases back under the same rule (the migration's down()).
 */
final class HelpGlossaryUpdate
{
    /**
     * @param  array<string, list<array{0: string, 1: string}>>  $articles  slug => [shipped phrase, glossary phrase]
     * @return array{changed: list<string>, skipped: array<string, string>}
     */
    public static function run(array $articles, bool $reverse = false): array
    {
        $report = ['changed' => [], 'skipped' => []];

        foreach ($articles as $slug => $pairs) {
            $row = DB::table('help_articles')->where('slug', $slug)->first(['id', 'content']);
            if ($row === null) {
                $report['skipped'][$slug] = 'not there';

                continue;
            }

            $content = (string) $row->content;
            foreach ($pairs as [$shipped, $glossary]) {
                [$from, $to] = $reverse ? [$glossary, $shipped] : [$shipped, $glossary];
                if (! str_contains($content, $from)) {
                    $report['skipped'][$slug] = str_contains($content, $to) ? 'already done' : 'edited by an admin';

                    continue 2;
                }
            }

            foreach ($pairs as [$shipped, $glossary]) {
                [$from, $to] = $reverse ? [$glossary, $shipped] : [$shipped, $glossary];
                $content = str_replace($from, $to, $content);
            }

            DB::table('help_articles')->where('id', $row->id)->update(['content' => $content, 'updated_at' => now()]);
            $report['changed'][] = $slug;
        }

        return $report;
    }

    /** @param array{changed: list<string>, skipped: array<string, string>} $report */
    public static function describe(array $report): string
    {
        $skipped = array_map(fn ($slug, $why) => "{$slug} ({$why})", array_keys($report['skipped']), $report['skipped']);

        return 'Hilfe-Center glossary: changed '.count($report['changed']).($report['changed'] ? ' ['.implode(', ', $report['changed']).']' : '')
            .'; skipped '.count($skipped).($skipped ? ' ['.implode(', ', $skipped).']' : '');
    }
}
