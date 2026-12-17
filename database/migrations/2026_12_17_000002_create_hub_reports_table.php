<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Step family: what this app reported to the hub (`deadline`, `block`), one row per record and person.
 *
 * - The row says the record is out there (so a deadline that goes away is reported as `deleted`, and only then), with a
 *   fingerprint of what was sent (a block is only reported again when it changed) and the last revision.
 * - `status`: `sent` (the hub took it), `pending` (queued or waiting for a retry) or `failed` (refused or given up);
 *   failed and long-pending rows are what the settings show with „Erneut senden“ (K4).
 *
 * A new table: nothing existing is touched. Rows go with their user.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hub_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('resource', 40);
            $table->string('subject', 200);
            $table->string('event_id', 40)->nullable();
            $table->string('fingerprint', 64)->nullable();
            $table->unsignedBigInteger('revision')->default(0);
            $table->boolean('deleted')->default(false);
            $table->string('status', 10)->default('pending');
            $table->string('reason', 40)->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'subject']);
            $table->index(['user_id', 'status']);
            $table->index('event_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hub_reports');
    }
};
