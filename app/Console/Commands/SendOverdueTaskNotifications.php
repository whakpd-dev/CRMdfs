<?php

namespace App\Console\Commands;

use App\Jobs\SendTelegramNotification;
use App\Models\Task;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SendOverdueTaskNotifications extends Command
{
    protected $signature = 'tasks:overdue';

    protected $description = 'Send grouped notifications for overdue tasks';

    private const REPEAT_INTERVAL_DAYS = 3;

    public function handle(NotificationService $service): void
    {
        $excludedStatuses = ['completed', 'rejected', 'testing', 'waiting_after_resolution'];

        $tasks = Task::whereNotIn('status', $excludedStatuses)
            ->whereNotNull('completion_date')
            ->where('completion_date', '<', now())
            ->where('is_template', false)
            ->where(function ($q) {
                $q->whereNull('overdue_notified_at')
                  ->orWhere('overdue_notified_at', '<', Carbon::now()->subDays(self::REPEAT_INTERVAL_DAYS));
            })
            ->get();

        if ($tasks->isEmpty()) {
            return;
        }

        $userTasks = [];

        foreach ($tasks as $task) {
            $task->refresh();
            if (in_array($task->status, $excludedStatuses)) {
                continue;
            }

            $users = collect([$task->user, $task->responsible])
                ->merge($task->responsibles ?? [])
                ->unique('id')
                ->filter();
            $recipients = $service->filterUsers($users, 'task_overdue');

            $statusText = Task::STATUSES[$task->status] ?? $task->status;
            $taskUrl = route('tasks.index', ['task_id' => $task->id]);

            foreach ($recipients as $user) {
                $userTasks[$user->id]['user'] = $user;
                $userTasks[$user->id]['tasks'][] = [
                    'task' => $task,
                    'url' => $taskUrl,
                    'status' => $statusText,
                ];
            }

            $task->update(['overdue_notified_at' => now()]);
        }

        foreach ($userTasks as $data) {
            $user = $data['user'];
            $taskList = $data['tasks'];
            $count = count($taskList);

            $taskWord = $this->pluralize($count, 'задача', 'задачи', 'задач');

            if ($count <= 5) {
                $lines = ["⚠️ <b>Просрочено {$count} {$taskWord}:</b>\n"];
                foreach ($taskList as $i => $item) {
                    $num = $i + 1;
                    $lines[] = "{$num}. <a href=\"{$item['url']}\">{$item['task']->title}</a> — {$item['status']}";
                }
                $text = implode("\n", $lines);
            } else {
                $lines = ["⚠️ <b>Просрочено {$count} {$taskWord}.</b>\n\nТоп-5:"];
                $shown = array_slice($taskList, 0, 5);
                foreach ($shown as $i => $item) {
                    $num = $i + 1;
                    $lines[] = "{$num}. <a href=\"{$item['url']}\">{$item['task']->title}</a> — {$item['status']}";
                }
                $remaining = $count - 5;
                $remainWord = $this->pluralize($remaining, 'задача', 'задачи', 'задач');
                $lines[] = "\n...и ещё {$remaining} {$remainWord}.";
                $text = implode("\n", $lines);
            }

            \inotify(collect([$user]), 'task_overdue', [
                'title' => "⚠️ Просрочено {$count} {$taskWord}",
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
