<?php

namespace App\Console\Commands;

use App\Jobs\SendTelegramNotification;
use App\Models\Task;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SendDeadlineTodayNotifications extends Command
{
    protected $signature = 'tasks:deadline-today';

    protected $description = 'Send morning notification about tasks with deadline today';

    public function handle(NotificationService $service): void
    {
        $todayStart = Carbon::today();
        $todayEnd = Carbon::today()->endOfDay();

        $tasks = Task::whereNotIn('status', ['completed', 'rejected'])
            ->where('is_template', false)
            ->whereNotNull('completion_date')
            ->whereBetween('completion_date', [$todayStart, $todayEnd])
            ->get();

        if ($tasks->isEmpty()) {
            return;
        }

        $userTasks = [];

        foreach ($tasks as $task) {
            $users = collect([$task->responsible])
                ->merge($task->responsibles ?? [])
                ->unique('id')
                ->filter();
            $recipients = $service->filterUsers($users, 'task_deadline_today');

            $statusText = Task::STATUSES[$task->status] ?? $task->status;
            $time = $task->completion_date->format('H:i');
            $taskUrl = route('tasks.index', ['task_id' => $task->id]);

            foreach ($recipients as $user) {
                $userTasks[$user->id]['user'] = $user;
                $userTasks[$user->id]['tasks'][] = [
                    'task' => $task,
                    'url' => $taskUrl,
                    'status' => $statusText,
                    'time' => $time,
                ];
            }
        }

        foreach ($userTasks as $data) {
            $user = $data['user'];
            $taskList = $data['tasks'];
            $count = count($taskList);

            $taskWord = $this->pluralize($count, 'задача', 'задачи', 'задач');

            $lines = ["🔔 <b>Сегодня дедлайн у {$count} {$taskWord}:</b>\n"];

            $shown = array_slice($taskList, 0, 10);
            foreach ($shown as $i => $item) {
                $num = $i + 1;
                $lines[] = "{$num}. <a href=\"{$item['url']}\">{$item['task']->title}</a> — до {$item['time']}, {$item['status']}";
            }

            if ($count > 10) {
                $remaining = $count - 10;
                $remainWord = $this->pluralize($remaining, 'задача', 'задачи', 'задач');
                $lines[] = "\n...и ещё {$remaining} {$remainWord}.";
            }

            $text = implode("\n", $lines);

            \inotify(collect([$user]), 'task_deadline_today', [
                'title' => "🔔 Сегодня дедлайн у {$count} {$taskWord}",
            ]);

            SendTelegramNotification::dispatch($user->telegram_id, $text);
        }
    }

    private function pluralize(int $n, string $one, string $few, string $many): string
    {
        $mod10 = $n % 10;
        $mod100 = $n % 100;

        if ($mod10 === 1 && $mod100 !== 11) {
            return $one;
        }
        if ($mod10 >= 2 && $mod10 <= 4 && ($mod100 < 10 || $mod100 >= 20)) {
            return $few;
        }
        return $many;
    }
}
