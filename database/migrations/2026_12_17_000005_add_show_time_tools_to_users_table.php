<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Decision 5 (Niels, 2026-12-17): „Nur Liste“. Until the first block exists the board hides the time line, the
 * battery, „Feierabend“ and the block card; `show_time_tools` is the person's way to switch them on earlier
 * (Einstellungen). Additive: false for everyone, which changes nothing for anyone with a block.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('show_time_tools')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('show_time_tools');
        });
    }
};
