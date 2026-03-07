<?php

namespace App\Console\Commands;

use App\Jobs\SendTelegramNotification;
use App\Models\User;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SendBirthdayNotifications extends Command
{
    protected $signature = 'notify:birthdays';

    protected $description = 'Notify all employees about birthdays today and upcoming in 1 day';

    public function handle(NotificationService $service): void
    {
        $this->notifyBirthdaysOn(Carbon::today(), 'сегодня', $service);
        $this->notifyBirthdaysOn(Carbon::tomorrow(), 'завтра', $service);
    }

    private function notifyBirthdaysOn(Carbon $date, string $label, NotificationService $service): void
    {
        $birthdayUsers = User::whereNotNull('birth_date')
            ->whereMonth('birth_date', $date->month)
            ->whereDay('birth_date', $date->day)
            ->with('subdivision')
            ->get();

        if ($birthdayUsers->isEmpty()) {
            return;
        }

        $recipients = User::whereNotNull('telegram_id')
            ->where('telegram_id', '!=', '')
            ->with('subdivision')
            ->get()
            ->filter(fn($u) => $service->userWantsNotification($u, 'birthday_notification'));

        if ($recipients->isEmpty()) {
            return;
        }

        foreach ($birthdayUsers as $birthdayUser) {
            $age = $birthdayUser->birth_date->diffInYears($date);
            $ageWord = $this->pluralizeYears($age);

            $fullName = trim("{$birthdayUser->name} {$birthdayUser->surname}");
            $position = $birthdayUser->position ? " ({$birthdayUser->position})" : '';

            if ($label === 'сегодня') {
                $text = "🎂 <b>Сегодня день рождения!</b>\n\n🎉 <b>{$fullName}</b>{$position} — {$age} {$ageWord}!\n\nНе забудьте поздравить!";
            } else {
                $text = "🎂 <b>Завтра день рождения!</b>\n\n🎁 <b>{$fullName}</b>{$position} — исполняется {$age} {$ageWord}";
            }

            $birthdayRootId = $this->getRootSubdivisionId($birthdayUser);

            foreach ($recipients as $recipient) {
                if ($recipient->id === $birthdayUser->id && $label === 'завтра') {
                    continue;
                }

                if ($recipient->id === $birthdayUser->id && $label === 'сегодня') {
                    $personalText = "🎂 <b>С Днём Рождения!</b> 🎉\n\nПоздравляем вас с {$age}-летием! Желаем здоровья, успехов и всего самого лучшего!";
                    SendTelegramNotification::dispatch($recipient->telegram_id, $personalText);
                    continue;
                }

                if (!$this->isInSameSubdivisionTree($recipient, $birthdayRootId)) {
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

    private function isInSameSubdivisionTree(User $recipient, ?int $birthdayRootId): bool
    {
        if ($recipient->hasRole('Super-Admin') || $recipient->hasRole('Администратор')) {
            return true;
        }

        if ($birthdayRootId === null) {
            return true;
        }

        $recipientRootId = $this->getRootSubdivisionId($recipient);

        return $recipientRootId === $birthdayRootId;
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
