<?php

namespace App\Console\Commands;

use App\Jobs\SendTelegramNotification;
use App\Models\User;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SendWorkAnniversaryNotifications extends Command
{
    protected $signature = 'notify:work-anniversaries';

    protected $description = 'Notify about work anniversaries (full years) today';

    public function handle(NotificationService $service): void
    {
        $today = Carbon::today();

        $anniversaryUsers = User::whereNotNull('date_of_entry')
            ->whereMonth('date_of_entry', $today->month)
            ->whereDay('date_of_entry', $today->day)
            ->where('date_of_entry', '<', $today)
            ->with('subdivision')
            ->get();

        if ($anniversaryUsers->isEmpty()) {
            return;
        }

        $recipients = User::whereNotNull('telegram_id')
            ->where('telegram_id', '!=', '')
            ->with('subdivision')
            ->get()
            ->filter(fn($u) => $service->userWantsNotification($u, 'work_anniversary'));

        if ($recipients->isEmpty()) {
            return;
        }

        foreach ($anniversaryUsers as $user) {
            $years = $user->date_of_entry->diffInYears($today);

            if ($years < 1) {
                continue;
            }

            $yearWord = $this->pluralizeYears($years);
            $fullName = trim("{$user->name} {$user->surname}");
            $position = $user->position ? " ({$user->position})" : '';

            $text = "🏆 <b>Годовщина работы!</b>\n\n<b>{$fullName}</b>{$position} — сегодня <b>{$years} {$yearWord}</b> в компании!\n\nПоздравляем! 🎉";

            $anniversaryRootId = $this->getRootSubdivisionId($user);

            foreach ($recipients as $recipient) {
                if ($recipient->id === $user->id) {
                    $personalText = "🏆 <b>Поздравляем с годовщиной!</b>\n\nСегодня исполняется <b>{$years} {$yearWord}</b> как вы в нашей команде! Спасибо за ваш вклад и преданность! 🎉";
                    SendTelegramNotification::dispatch($recipient->telegram_id, $personalText);
                    continue;
                }

                if (!$this->isInSameSubdivisionTree($recipient, $anniversaryRootId)) {
                    continue;
                }

                SendTelegramNotification::dispatch($recipient->telegram_id, $text);
            }
        }
    }

    private function getRootSubdivisionId(User $user): ?int
    {
        $subdivision = $user->subdivision;
        if (!$subdivision) {
            return null;
        }
        return $subdivision->root_ancestor->id;
    }

    private function isInSameSubdivisionTree(User $recipient, ?int $anniversaryRootId): bool
    {
        if ($recipient->hasRole('Super-Admin') || $recipient->hasRole('Администратор')) {
            return true;
        }

        if ($anniversaryRootId === null) {
            return true;
        }

        $recipientRootId = $this->getRootSubdivisionId($recipient);

        return $recipientRootId === $anniversaryRootId;
    }

    private function pluralizeYears(int $n): string
    {
        $mod10 = $n % 10;
        $mod100 = $n % 100;

        if ($mod10 === 1 && $mod100 !== 11) {
            return 'год';
        }
        if ($mod10 >= 2 && $mod10 <= 4 && ($mod100 < 10 || $mod100 >= 20)) {
            return 'года';
        }
        return 'лет';
    }
}
