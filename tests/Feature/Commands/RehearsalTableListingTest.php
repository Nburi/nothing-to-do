<?php

namespace Tests\Feature\Commands;

use App\Support\Rehearsal\DatabaseSnapshot;
use App\Support\Release\SwitchPreflight;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Found on the first MariaDB dry run (2026-12-01): `Schema::getTables()` without a schema
 * lists the tables of every database the user may see. The rehearsal copy sat next to the
 * dev database, so the preflight counted `areas` (only in the dev database) and failed.
 * SQLite shows the same thing through an attached database.
 *
 * No RefreshDatabase: SQLite cannot ATTACH inside a transaction.
 */
class RehearsalTableListingTest extends TestCase
{
    private function withForeignDatabase(): void
    {
        DB::statement("ATTACH DATABASE ':memory:' AS other");
        DB::statement('CREATE TABLE other.only_in_the_other_database (id INTEGER PRIMARY KEY)');
        DB::statement('CREATE TABLE copy_table (id INTEGER PRIMARY KEY)');
    }

    public function test_the_table_list_holds_only_the_connected_database(): void
    {
        $this->withForeignDatabase();

        $this->assertContains('copy_table', DatabaseSnapshot::tableNames());
        $this->assertNotContains('only_in_the_other_database', DatabaseSnapshot::tableNames());
    }

    public function test_the_preflight_counts_only_tables_of_the_connected_database(): void
    {
        $this->withForeignDatabase();

        $counts = app(SwitchPreflight::class)->run()['counts'] ?? null;

        $this->assertIsArray($counts);
        $this->assertArrayHasKey('copy_table', $counts);
        $this->assertArrayNotHasKey('only_in_the_other_database', $counts);
    }
}
