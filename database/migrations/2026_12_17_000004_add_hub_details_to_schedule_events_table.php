<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Step family, link 7: what the Kalender sends along with an appointment (hub shape `dated-item`): its own colour
 * (#RRGGBB), where it is and a note. Shown with the read-only Termin; never edited here.
 *
 * Additive only: nullable columns, null on every existing row and on every own Termin.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schedule_events', function (Blueprint $table) {
            $table->string('hub_color', 7)->nullable();
            $table->string('hub_location', 200)->nullable();
            $table->text('hub_description')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('schedule_events', function (Blueprint $table) {
            $table->dropColumn(['hub_color', 'hub_location', 'hub_description']);
        });
    }
};
