<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Step focus-flex: work sessions with or without the pomodoro rhythm, per user.
 *
 * - `focus_pomodoro`: true = 25 / 5 / 15 as before (REQUIREMENTS § 3), false = free mode (no forced
 *   breaks, the timer counts the work session up or down). Default true, so every existing user keeps
 *   exactly what they have today.
 * - `focus_timer_up`: free mode only, how the timer reads: false = time left (default), true = time
 *   worked so far. Remembered per user, so every device shows the same.
 *
 * Additive only: two columns with defaults, nothing read from or dropped out of another column. The
 * old per-user pomodoro columns of the old screens stay untouched.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('focus_pomodoro')->default(true);
            $table->boolean('focus_timer_up')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['focus_pomodoro', 'focus_timer_up']);
        });
    }
};
