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

    protected $description = 'Send reminders X days/hours before task completion when still in created status';

    public function handle(NotificationService $service): void
    {
        $value = (int) Setting::get('reminder_value', 1);
        $unit  = Setting::get('reminder_unit', 'days'); // days|hours

        $until = $unit === 'hours' ? Carbon::now()->addHours($value) : Carbon::now()->addDays($value);

        $tasks = Task::where('status', 'created')
            ->whereNotNull('completion_date')
            ->whereBetween('completion_date', [now(), $until])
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
        }
    }
}
