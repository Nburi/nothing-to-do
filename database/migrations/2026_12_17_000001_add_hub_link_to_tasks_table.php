<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Step family: a task that arrived through the hub's `inbox` sink (a homework from the Agenda) keeps its link id and
 * where it came from, so a repeated delivery updates the same task and the card can say „↳ aus Agenda“.
 *
 * - `hub_link_id`: the hub's link id, unique per user (the sink is idempotent over it). Null for every own task.
 * - `hub_source_name`, `hub_source_color`, `hub_source_color_dark`, `hub_source_url`: the thread back to the source.
 *
 * Additive only: nullable columns, null on every existing row. A task with a `hub_link_id` is never reported back
 * to the hub (loop protection, docs/family.md 6.2).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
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
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'hub_link_id']);
            $table->dropColumn(['hub_link_id', 'hub_source_name', 'hub_source_color', 'hub_source_color_dark', 'hub_source_url']);
        });
    }
};
