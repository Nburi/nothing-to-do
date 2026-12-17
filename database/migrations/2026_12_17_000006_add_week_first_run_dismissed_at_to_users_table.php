<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Hub family run: the week plan's first run can be dismissed for good („Überspringen“ stays skipped; „Mit Hilfe
 * einrichten“ in the empty week plan brings it back). Additive: null for everyone.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('week_first_run_dismissed_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('week_first_run_dismissed_at');
        });
    }
};
