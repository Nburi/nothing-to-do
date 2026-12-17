<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Step family, link 7 (docs/family.md 6.2): an appointment from the Kalender arrives through the `appointments` sink
 * and lives as a Termin of the week plan (a schedule_events row without category). It keeps its link id and where it
 * came from, so a repeated delivery updates the same row and the week plan can say „↳ aus Kalender“.
 *
 * - `hub_link_id`: the hub's link id, unique per user (the sink is idempotent over it). Null for every own block.
 * - `hub_source_name`, `hub_source_color`, `hub_source_color_dark`, `hub_source_url`: the thread back to the source.
 *
 * Additive only: nullable columns, null on every existing row. A row with a `hub_link_id` is never reported back to
 * the hub as a `block` (loop protection) and cannot be edited here (the Kalender is the truth).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schedule_events', function (Blueprint $table) {
            $table->string('hub_link_id', 100)->nullable();
            $table->string('hub_source_name', 60)->nullable();
            $table->string('hub_source_color', 7)->nullable();
            $table->string('hub_source_color_dark', 7)->nullable();
            $table->string('hub_source_url', 2000)->nullable();
            $table->unique(['user_id', 'hub_link_id']);
        });
    }

    public function down(): void
    {
        Schema::table('schedule_events', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'hub_link_id']);
            $table->dropColumn(['hub_link_id', 'hub_source_name', 'hub_source_color', 'hub_source_color_dark', 'hub_source_url']);
        });
    }
};
