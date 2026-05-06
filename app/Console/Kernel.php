<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        $schedule->command('manage:scheduled-tasks')->everyMinute();
        $schedule->command('tasks:reminders')->hourly();
        $schedule->command('tasks:overdue')->daily();
        $schedule->command('tasks:deadline-today')->dailyAt('08:00');
        $schedule->command('tasks:daily-digest')->dailyAt('09:00');
        $schedule->command('notify:birthdays')->dailyAt('09:00');
        $schedule->command('notify:work-anniversaries')->dailyAt('09:30');
        $schedule->command('notify:holidays')->dailyAt('10:00');
        $schedule->command('files:cleanup-pending --orphans')->hourly();
        // Refresh 1C schedules three times a day.
        $schedule->command('onec:sync-schedule')->cron('0 0,8,16 * * *');
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
