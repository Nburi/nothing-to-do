<?php

namespace App\Console\Commands;

use App\Hub\HubReporter;
use App\Models\User;
use Illuminate\Console\Command;
use NothingToDo\HubClient\Facades\Hub;

/**
 * Step family: moves the reported week-plan window on (`block`, the next 14 days). A change of the week plan is
 * reported at once; this daily run adds the day that came into the window. Only people connected to the hub;
 * without a hub it does nothing.
 */
class HubReportBlocks extends Command
{
    protected $signature = 'hub:report-blocks';

    protected $description = 'Report the next days of the week plan to the nothing-to-do hub (people connected to it)';

    public function handle(HubReporter $reporter): int
    {
        if (! Hub::configured()) {
            return self::SUCCESS;
        }

        $count = 0;
        User::query()->whereNotNull('hub_sub')->each(function (User $user) use ($reporter, &$count) {
            $reporter->blocks($user);
            $count++;
        });
        $this->info("Week plan reported for {$count} people.");

        return self::SUCCESS;
    }
}
