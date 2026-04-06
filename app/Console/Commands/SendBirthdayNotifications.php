<?php

namespace App\Console\Commands;

use App\Jobs\SendTelegramNotification;
use App\Models\Subdivision;
use App\Models\User;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SendBirthdayNotifications extends Command
{
    protected $signature = 'notify:birthdays';

    protected $description = 'Notify all employees about birthdays today and upcoming in 1 day';

    /** Eager-load depth for subdivision.parent chain (org tree height). */
    private const SUBDIVISION_PARENT_CHAIN = 'subdivision.parent.parent.parent.parent.parent.parent.parent.parent.parent.parent';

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
            ->with(self::SUBDIVISION_PARENT_CHAIN)
            ->get();

        if ($birthdayUsers->isEmpty()) {
            return;
        }

        $recipients = User::whereNotNull('telegram_id')
            ->where('telegram_id', '!=', '')
            ->with(self::SUBDIVISION_PARENT_CHAIN)
            ->get()
            ->filter(fn ($u) => $service->userWantsNotification($u, 'birthday_notification'));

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

            $birthdayBranchId = $this->getBranchSubdivisionId($birthdayUser);

            foreach ($recipients as $recipient) {
                if ($recipient->id === $birthdayUser->id && $label === 'завтра') {
                    continue;
                }

                if ($recipient->id === $birthdayUser->id && $label === 'сегодня') {
                    $personalText = "🎂 <b>С Днём Рождения!</b> 🎉\n\nПоздравляем вас с {$age}-летием! Желаем здоровья, успехов и всего самого лучшего!";
                    SendTelegramNotification::dispatch($recipient->telegram_id, $personalText);

                    continue;
                }

                if (! $this->shouldReceiveColleagueBirthdayNotice($recipient, $birthdayBranchId)) {
                    continue;
                }

                SendTelegramNotification::dispatch($recipient->telegram_id, $text);
            }
        }
    }

    /**
     * Branch key: direct child of org root on the path from the user's subdivision upward.
     * Colleagues under the same top-level branch (e.g. same network under one holding) get notices; sibling branches do not.
     */
    private function getBranchSubdivisionId(User $user): ?int
    {
        $subdivision = $user->subdivision;
        if (! $subdivision) {
            return null;
        }

        return $this->branchKeyForSubdivision($subdivision);
    }

    private function branchKeyForSubdivision(Subdivision $subdivision): int
    {
        $current = $subdivision;
        while (true) {
            $parent = $current->parent;
            if ($parent === null) {
                return $current->id;
            }
            if ($parent->parent_id === null) {
                return $current->id;
            }
            $current = $parent;
        }
    }

    private function shouldReceiveColleagueBirthdayNotice(User $recipient, ?int $birthdayBranchId): bool
    {
        if ($recipient->hasRole('Super-Admin') || $recipient->hasRole('Администратор')) {
            return true;
        }

        if ($birthdayBranchId === null) {
            return false;
        }

        $recipientBranchId = $this->getBranchSubdivisionId($recipient);

        return $recipientBranchId !== null && $recipientBranchId === $birthdayBranchId;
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
