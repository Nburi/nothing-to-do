<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Round 2 (2026-12-18), Niels: "Timezones: yes", "timezone settings: yes".
 *
 * Additive and nullable: `timezone` holds the IANA zone (Europe/Zurich, America/New_York). Null keeps the old
 * behaviour (`timezone_offset` plus `timezone_auto_dst`) untouched, so no existing account changes by itself.
 * `timezone_checked_at` remembers that the one-time hint "Stimmt deine Zeitzone?" was answered or dismissed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('timezone', 64)->nullable()->after('timezone_auto_dst');
            $table->timestamp('timezone_checked_at')->nullable()->after('timezone');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['timezone', 'timezone_checked_at']);
        });
    }
};
