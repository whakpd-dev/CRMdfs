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
            // For daily reminders, we need to be more precise
            // Calculate the exact number of days from now
            $now = Carbon::now();

            // Calculate the window based on completion_date - value days
            // This will find tasks that are due exactly $value days from now
            $windowStart = $now->copy()->addDays($value)->startOfDay();
            $windowEnd = $now->copy()->addDays($value)->endOfDay();
        }

        // Find tasks that are due exactly within our target window and haven't been reminded yet
        $tasks = Task::where('status', 'created')
            ->where('is_template', false)
            ->whereNotNull('completion_date')
            ->whereBetween('completion_date', [$windowStart, $windowEnd])
            ->where(function ($query) {
                $query->whereNull('reminded_at')
                    ->orWhere('reminded_at', '<', Carbon::now()->subDays(1));
            })
            ->get();

        foreach ($tasks as $task) {
            $task->refresh();
            if ($task->status !== 'created') {
                continue;
            }

            $allResponsibles = collect([$task->responsible])
                ->merge($task->responsibles ?? [])
                ->unique('id')
                ->filter();
            $recipients = $service->filterUsers($allResponsibles, 'task_reminder');
            // Build plain text similar to Telegram message (without HTML)
            Carbon::setLocale('ru');
            $diffHuman = Carbon::now()->diffForHumans($task->completion_date, true, false, 2);
            // $plainText = "Напоминаем о необходимости выполнения задачи {$task->title}. До завершения осталось {$diffHuman}.";
            $text = "⏰ Напоминаем о необходимости выполнения задачи <a href=\"" . route('tasks.index', ['task_id' => $task->id]) . "\"><b>{$task->title}</b></a>.\nДо завершения осталось {$diffHuman}.";

            // Internal notification
            \inotify($recipients, 'task_reminder', [
                'task_id' => $task->id,
                'title'   => $text,
            ]);
            foreach ($recipients as $user) {
                // Set locale to Russian for human-readable time difference
                Carbon::setLocale('ru');
                SendTelegramNotification::dispatch($user->telegram_id, $text);
            }

            // Mark the task as reminded
            $task->reminded_at = Carbon::now();
            $task->save();
        }
    }
}
