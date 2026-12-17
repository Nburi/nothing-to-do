<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Step focus-flex: a task taken out of a work session with a reason is not suggested again too soon.
 *
 * - `snoozed_until` (local date): "Heute nicht" and "Wartet auf …" set it; the pick engine leaves the
 *   task out until that day. The task stays on the board as it was.
 * - `waiting_for`: the short note of "Wartet auf …" (who or what), shown on the row while it waits.
 *
 * "Blockiert durch …" needs no column: it is the existing `tasks.waits_on_id` ("wartet auf", step 4.3),
 * now allowed between any two open tasks of a user, not only inside one project.
 *
 * Additive only: nullable, no default, null on every existing row (nothing is snoozed yet).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->date('snoozed_until')->nullable();
            $table->string('waiting_for', 120)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropColumn(['snoozed_until', 'waiting_for']);
        });
    }
};
