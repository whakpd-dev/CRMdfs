<?php

namespace App\Console\Commands;

use App\Jobs\SendTelegramNotification;
use App\Models\Holiday;
use App\Models\User;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SendHolidayNotifications extends Command
{
    protected $signature = 'notify:holidays';

    protected $description = 'Send holiday congratulations to all employees';

    public function handle(NotificationService $service): void
    {
        $today = Carbon::today();

        $holidays = Holiday::where(function ($q) use ($today) {
            $q->where('recurring', true)
              ->whereMonth('date', $today->month)
              ->whereDay('date', $today->day);
        })->orWhere(function ($q) use ($today) {
            $q->where('recurring', false)
              ->whereDate('date', $today);
        })->get();

        if ($holidays->isEmpty()) {
            return;
        }

        $recipients = User::whereNotNull('telegram_id')
            ->where('telegram_id', '!=', '')
            ->get()
            ->filter(fn($u) => $service->userWantsNotification($u, 'holiday_notification'));

        if ($recipients->isEmpty()) {
            return;
        }

        $emojis = [
            'Новый год' => '🎄',
            'Рождество Христово' => '⭐',
            'День защитника Отечества' => '🎖️',
            'Международный женский день' => '🌷',
            'Праздник Весны и Труда' => '🌸',
            'День Победы' => '🎗️',
            'День России' => '🇷🇺',
            'День народного единства' => '🤝',
        ];

        foreach ($holidays as $holiday) {
            $emoji = $emojis[$holiday->name] ?? '🎉';
            $text = "{$emoji} <b>Поздравляем с праздником!</b>\n\n{$emoji} <b>{$holiday->name}</b>\n\nЖелаем прекрасного дня и отличного настроения!";

            foreach ($recipients as $recipient) {
                SendTelegramNotification::dispatch($recipient->telegram_id, $text);
            }
        }
    }
}
