<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        $schedule->command('payments:daily-summary')->dailyAt('00:05');
        // Purge expired unpaid applications hourly (configurable)
        $schedule->command('applications:purge-expired --dry-run')
            ->dailyAt('00:10'); // daily dry-run report
        $schedule->command('applications:purge-expired')
            ->hourlyAt(15); // actual purge each hour at minute 15
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
