<?php

namespace App\Services;

use App\Models\Task;
use App\Models\User;

class TaskNotificationTextService
{
    public function created(Task $task): string
    {
        $priorityText = Task::PRIORITIES[$task->priority] ?? $task->priority;
        $deadline = $task->completion_date?->format('d.m H:i') ?? '—';

        return $this->withMeta($task, "🆕 Создана новая задача:\n".$this->linkedTask($task))
            ."\nПриоритет: {$priorityText}.\nДедлайн: {$deadline}";
    }

    public function comment(Task $task, bool $isSubtask = false): string
    {
        $target = $isSubtask ? 'подзадаче' : 'задаче';

        return $this->withMeta($task, "💬 Добавлен комментарий к {$target}:\n".$this->linkedTask($task));
    }

    public function inTesting(Task $task): string
    {
        return $this->withMeta($task, "Задача отправлена на проверку:\n".$this->linkedTask($task));
    }

    public function completed(Task $task): string
    {
        return $this->withMeta($task, "✅ Выполнена задача:\n".$this->linkedTask($task));
    }

    public function rejected(Task $task, ?User $actor = null): string
    {
        $text = $this->withMeta($task, "❌ Задача отклонена:\n".$this->linkedTask($task));
        if ($actor) {
            $text .= "\nОтклонил: ".$this->userName($actor);
        }

        return $text;
    }

    public function returned(Task $task, string $previousStatus, ?User $actor = null): string
    {
        $previousStatusText = Task::STATUSES[$previousStatus] ?? $previousStatus;
        $newStatusText = Task::STATUSES[$task->status] ?? $task->status;
        $text = $this->withMeta($task, "🔄 Задача возвращена в работу:\n".$this->linkedTask($task));
        $text .= "\n{$previousStatusText} → {$newStatusText}";
        if ($actor) {
            $text .= "\nВернул: ".$this->userName($actor);
        }

        return $text;
    }

    public function delegated(Task $task): string
    {
        $deadline = $task->completion_date?->format('d.m H:i') ?? '—';

        return $this->withMeta($task, "📋 Вам назначена задача:\n".$this->linkedTask($task))
            ."\nДедлайн: {$deadline}";
    }

    private function withMeta(Task $task, string $headline): string
    {
        $task->loadMissing(['user', 'responsible', 'responsibles']);

        return rtrim($headline)
            ."\nОтветственный: ".$this->responsibleNames($task)
            ."\nПостановщик: ".$this->userName($task->user);
    }

    private function linkedTask(Task $task): string
    {
        $label = e($task->display_number.' '.$task->title);

        return '<a href="'.route('tasks.show', $task).'"><b>'.$label.'</b></a>';
    }

    private function responsibleNames(Task $task): string
    {
        $users = $task->responsibles->isNotEmpty()
            ? $task->responsibles
            : collect([$task->responsible])->filter();

        if ($users->isEmpty()) {
            return '—';
        }

        return $users->map(fn (User $user) => $this->userName($user))->join(', ');
    }

    private function userName(?User $user): string
    {
        if (! $user) {
            return '—';
        }

        return trim($user->name.' '.$user->surname.' '.($user->position ?: ''));
    }
}
