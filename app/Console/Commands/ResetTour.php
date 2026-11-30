<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

/**
 * The switch night (runbook step 5.4): the migration stamped every existing account as "has seen the
 * tour" (`users.shell_tour_seen_at`) so nobody is pushed through it by a deploy. At the switch Niels
 * decided they see it once: this clears the stamp. Nothing else changes, new accounts are not touched
 * (their stamp is already null), and a rerun later would show the tour a second time to people who
 * already saw it, so outside maintenance mode it asks for --force.
 */
class ResetTour extends Command
{
    protected $signature = 'app:reset-tour
        {--dry-run : Only count the accounts, change nothing}
        {--force : Run although the app is live (a rerun shows the tour a second time)}';

    protected $description = 'Show the first-run tour of the new app once more to every account that has seen it (switch night)';

    public function handle(): int
    {
        $query = User::query()->whereNotNull('shell_tour_seen_at');
        $count = $query->count();

        if ($this->option('dry-run')) {
            $this->info("Would reset the tour for {$count} account(s). Nothing changed.");

            return self::SUCCESS;
        }

        if (! $this->option('force') && ! $this->laravel->isDownForMaintenance()) {
            $this->error('The app is live. Run this during the switch (php artisan down), or pass --force if you really want the tour shown again.');

            return self::FAILURE;
        }

        $reset = $query->update(['shell_tour_seen_at' => null]);

        $this->info("Tour reset for {$reset} account(s): they see it once on their next visit to the new app.");

        return self::SUCCESS;
    }
}
