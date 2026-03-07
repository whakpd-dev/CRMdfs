<?php

namespace App\Console\Commands;

use App\Http\Controllers\TelegramWebhookController;
use Illuminate\Console\Command;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TelegramPoll extends Command
{
    protected $signature = 'telegram:poll';
    protected $description = 'Poll Telegram Bot API for updates (long polling)';

    public function handle(): void
    {
        $token = config('services.telegram.bot_token');
        if (!$token) {
            $this->error('TELEGRAM_BOT_TOKEN is not set.');
            return;
        }

        $apiUrl = "https://api.telegram.org/bot{$token}";
        $offset = 0;

        $this->info("Starting Telegram long polling for bot {$token}...");

        while (true) {
            try {
                $response = Http::timeout(35)->get("{$apiUrl}/getUpdates", [
                    'offset' => $offset,
                    'timeout' => 30,
                ]);

                if (!$response->successful()) {
                    $this->warn('Telegram API error: ' . $response->body());
                    sleep(5);
                    continue;
                }

                $data = $response->json();
                $updates = $data['result'] ?? [];

                foreach ($updates as $update) {
                    $offset = $update['update_id'] + 1;

                    $this->line("Processing update #{$update['update_id']}");

                    try {
                        $request = new Request([], [], [], [], [], [], json_encode($update));
                        $request->merge($update);

                        $controller = app(TelegramWebhookController::class);
                        $controller->handleWebhook($request);
                    } catch (\Throwable $e) {
                        Log::error('Telegram poll: error processing update', [
                            'update_id' => $update['update_id'],
                            'error' => $e->getMessage(),
                        ]);
                        $this->error("Error: {$e->getMessage()}");
                    }
                }
            } catch (\Throwable $e) {
                $this->error("Connection error: {$e->getMessage()}");
                sleep(5);
            }
        }
    }
}
