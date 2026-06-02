<?php

namespace App\Console\Commands;

use App\Jobs\SendTelegramNotification;
use App\Models\User;
use App\Services\BirthdayVisibilityService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SendBirthdayNotifications extends Command
{
    protected $signature = 'notify:birthdays';

    protected $description = 'Notify all employees about birthdays today and upcoming in 1 day';

    public function handle(BirthdayVisibilityService $birthdayVisibility): void
    {
        $this->notifyBirthdaysOn(Carbon::today(), 'сегодня', $birthdayVisibility);
        $this->notifyBirthdaysOn(Carbon::tomorrow(), 'завтра', $birthdayVisibility);
    }

    private function notifyBirthdaysOn(Carbon $date, string $label, BirthdayVisibilityService $birthdayVisibility): void
    {
        $birthdayUsers = User::whereNotNull('birth_date')
            ->whereMonth('birth_date', $date->month)
            ->whereDay('birth_date', $date->day)
            ->get();

        if ($birthdayUsers->isEmpty()) {
            return;
        }

        $recipients = User::whereNotNull('telegram_id')
            ->where('telegram_id', '!=', '')
            ->get();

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

            foreach ($recipients as $recipient) {
                if ($recipient->id === $birthdayUser->id && $label === 'завтра') {
                    continue;
                }

                if ($recipient->id === $birthdayUser->id && $label === 'сегодня') {
                    $personalText = "🎂 <b>С Днём Рождения!</b> 🎉\n\nПоздравляем вас с {$age}-летием! Желаем здоровья, успехов и всего самого лучшего!";
                    SendTelegramNotification::dispatch($recipient->telegram_id, $personalText);

                    continue;
                }

                if (! $birthdayVisibility->shouldNotifyAbout($recipient, $birthdayUser)) {
                    continue;
                }

                SendTelegramNotification::dispatch($recipient->telegram_id, $text);
            }
        }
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
