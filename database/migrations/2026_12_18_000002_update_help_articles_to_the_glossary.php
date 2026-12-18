<?php

use App\Support\HelpGlossaryUpdate;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Log;

/**
 * Round 2 (Niels 2026-12-18, "help-center: yes update them"): the Hilfe-Center articles in the glossary words.
 * Data only, no schema. Changes an article only while its shipped phrases are all still there (never an admin's
 * edit) and says what it skipped, in the log and on the console. down() puts the shipped phrases back.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->report(HelpGlossaryUpdate::run(require database_path('data/help-glossary-2026-12-18.php')));
    }

    public function down(): void
    {
        $this->report(HelpGlossaryUpdate::run(require database_path('data/help-glossary-2026-12-18.php'), reverse: true));
    }

    private function report(array $report): void
    {
        $line = HelpGlossaryUpdate::describe($report);
        Log::info($line);

        if (app()->runningInConsole() && ! app()->runningUnitTests()) {
            (new Symfony\Component\Console\Output\ConsoleOutput)->writeln("  <comment>{$line}</comment>");
        }
    }
};
