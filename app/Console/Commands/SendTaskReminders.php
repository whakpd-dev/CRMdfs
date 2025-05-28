<?php

namespace App\Console\Commands;

use App\Jobs\SendTelegramNotification;
use App\Models\Setting;
use App\Models\Task;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SendTaskReminders extends Command
{
    protected $signature = 'tasks:reminders';

    protected $description = 'Send reminders exactly X days/hours before task completion when still in created status';

    public function handle(NotificationService $service): void
    {
        $value = (int) Setting::get('reminder_value', 1);
        $unit  = Setting::get('reminder_unit', 'days'); // days|hours

        // Calculate the exact time window for which we want to send reminders
        if ($unit === 'hours') {
            // For hourly reminders (e.g., 12 hours), we want tasks due in 11-12 hours from now
            $windowStart = Carbon::now()->addHours($value - 1);
            $windowEnd = Carbon::now()->addHours($value);
        } else {
            // For daily reminders, we need a different approach since the scheduler runs hourly
            // We want tasks due exactly $value days from now, with a small buffer (1 hour) to catch edge cases
            $targetDate = Carbon::now()->addDays($value)->startOfDay();
            $windowStart = $targetDate->copy()->subHours(1); // 1 hour buffer before the day starts
            $windowEnd = $targetDate->copy()->addHours(25); // Catch the full day plus 1 hour buffer
        }

        // Find tasks that are due exactly within our target window and haven't been reminded yet
        $tasks = Task::where('status', 'created')
            ->whereNotNull('completion_date')
            ->whereBetween('completion_date', [$windowStart, $windowEnd])
            ->where(function ($query) {
                $query->whereNull('reminded_at')
                      ->orWhere('reminded_at', '<', Carbon::now()->subDays(1)); // Allow re-reminding after 1 day if task wasn't completed
            })
            ->get();

        foreach ($tasks as $task) {
            $recipients = $service->filterUsers([$task->responsible], 'task_reminder');
            foreach ($recipients as $user) {
                // Set locale to Russian for human-readable time difference
                Carbon::setLocale('ru');
                $diff = Carbon::now()->diffForHumans($task->completion_date, true);
                $text = "⏰ Напоминаем о необходимости выполнения задачи <a href=\"" . route('tasks.index', ['task_id' => $task->id]) . "\"><b>{$task->title}</b></a>.\nДо завершения осталось {$diff}.";
                SendTelegramNotification::dispatch($user->telegram_id, $text);
            }
            
            // Mark the task as reminded
            $task->reminded_at = Carbon::now();
            $task->save();
        }
    }
}
