<?php

namespace App\Console\Commands;

use App\Jobs\SendTelegramNotification;
use App\Models\Task;
use App\Models\User;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SendDailyDigest extends Command
{
    protected $signature = 'tasks:daily-digest';

    protected $description = 'Send daily morning digest with task summary for each user';

    public function handle(NotificationService $service): void
    {
        $users = User::whereNotNull('telegram_id')
            ->where('telegram_id', '!=', '')
            ->get();

        foreach ($users as $user) {
            if (!$service->userWantsNotification($user, 'daily_digest')) {
                continue;
            }

            $this->sendDigestForUser($user);
        }
    }

    private function sendDigestForUser(User $user): void
    {
        $activeStatuses = ['created', 'in_progress', 'testing', 'waiting_after_resolution'];

        $myTasks = Task::where('is_template', false)
            ->whereIn('status', $activeStatuses)
            ->where(function ($q) use ($user) {
                $q->where('responsible_id', $user->id)
                  ->orWhereHas('responsibles', fn($r) => $r->where('user_id', $user->id));
            });

        $totalActive = (clone $myTasks)->count();

        if ($totalActive === 0) {
            $text = "📊 <b>Доброе утро! Ваша сводка:</b>\n\n✅ Активных задач нет — хорошего дня!";
            SendTelegramNotification::dispatch($user->telegram_id, $text);

            return;
        }

        $inProgress = (clone $myTasks)->where('status', 'in_progress')->count();
        $created = (clone $myTasks)->where('status', 'created')->count();
        $onTesting = (clone $myTasks)->where('status', 'testing')->count();

        $overdue = (clone $myTasks)
            ->whereNotNull('completion_date')
            ->where('completion_date', '<', now())
            ->count();

        $todayStart = Carbon::today();
        $todayEnd = Carbon::today()->endOfDay();
        $deadlineToday = (clone $myTasks)
            ->whereNotNull('completion_date')
            ->whereBetween('completion_date', [$todayStart, $todayEnd])
            ->count();

        $tomorrowStart = Carbon::tomorrow();
        $tomorrowEnd = Carbon::tomorrow()->endOfDay();
        $deadlineTomorrow = (clone $myTasks)
            ->whereNotNull('completion_date')
            ->whereBetween('completion_date', [$tomorrowStart, $tomorrowEnd])
            ->count();

        $taskWord = $this->pluralize($totalActive, 'задача', 'задачи', 'задач');

        $lines = [];
        $lines[] = "📊 <b>Доброе утро! Ваша сводка:</b>\n";
        $lines[] = "📋 Активных задач: <b>{$totalActive}</b>";

        if ($created > 0) {
            $lines[] = "   🆕 Новых: {$created}";
        }
        if ($inProgress > 0) {
            $lines[] = "   🔧 В работе: {$inProgress}";
        }
        if ($onTesting > 0) {
            $lines[] = "   🔍 На проверке: {$onTesting}";
        }

        if ($overdue > 0) {
            $overdueWord = $this->pluralize($overdue, 'задача', 'задачи', 'задач');
            $lines[] = "\n⚠️ Просрочено: <b>{$overdue}</b> {$overdueWord}";
        }

        if ($deadlineToday > 0) {
            $todayWord = $this->pluralize($deadlineToday, 'задача', 'задачи', 'задач');
            $lines[] = "🔔 Дедлайн сегодня: <b>{$deadlineToday}</b> {$todayWord}";
        }

        if ($deadlineTomorrow > 0) {
            $tomorrowWord = $this->pluralize($deadlineTomorrow, 'задача', 'задачи', 'задач');
            $lines[] = "📅 Дедлайн завтра: <b>{$deadlineTomorrow}</b> {$tomorrowWord}";
        }

        $text = implode("\n", $lines);

        SendTelegramNotification::dispatch($user->telegram_id, $text);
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
