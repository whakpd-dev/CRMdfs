<?php

namespace App\Http\Controllers;

use App\Models\TelegramBindingLink;
use App\Services\TelegramService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class TelegramWebhookController extends Controller
{
    /**
     * The Telegram service instance.
     *
     * @var \App\Services\TelegramService
     */
    protected $telegramService;


    /**
     * Create a new controller instance.
     *
     * @param  \App\Services\TelegramService  $telegramService
     * @return void
     */
    public function __construct(TelegramService $telegramService)
    {
        $this->telegramService = $telegramService;
    }


    /**
     * Handle the incoming Telegram webhook request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function handleWebhook(Request $request)
    {
        // Log the incoming webhook data
        Log::info('Telegram webhook received', ['payload' => $request->all()]);

        // Get the update from Telegram
        $update = $request->all();

        // Process the update based on its type
        if (isset($update['message'])) {
            // Handle incoming message
            $this->handleMessage($update['message']);
        } elseif (isset($update['callback_query'])) {
            // Handle callback query (button clicks)
            $this->handleCallbackQuery($update['callback_query']);
        }

        // Always respond with 200 OK to acknowledge receipt
        return response()->json(['status' => 'success']);
    }

    /**
     * Handle incoming message from Telegram.
     *
     * @param  array  $message
     * @return void
     */
    private function handleMessage(array $message)
    {
        // Extract message details
        $chatId = $message['chat']['id'] ?? null;
        $text = $message['text'] ?? null;
        $username = $message['from']['username'] ?? null;
        $telegramId = $message['from']['id'] ?? null;

        if (!$chatId || !$text) {
            return;
        }

        // Check if this is a binding command
        if (strpos($text, '/bind') === 0) {
            $this->handleBindCommand($chatId, $text, $username, $telegramId);
            return;
        }

        // Process other message types
        Log::info('Telegram message received', [
            'chat_id' => $chatId,
            'text' => $text
        ]);
    }

    /**
     * Handle callback query from Telegram inline keyboards.
     *
     * @param  array  $callbackQuery
     * @return void
     */
    private function handleCallbackQuery(array $callbackQuery)
    {
        // Extract callback query details
        $callbackId = $callbackQuery['id'] ?? null;
        $chatId = $callbackQuery['message']['chat']['id'] ?? null;
        $data = $callbackQuery['data'] ?? null;

        if (!$callbackId || !$chatId || !$data) {
            return;
        }

        // Process callback query based on data
        // Add your callback handling logic here

        // Example: Log the callback query
        Log::info('Telegram callback query received', [
            'callback_id' => $callbackId,
            'chat_id' => $chatId,
            'data' => $data
        ]);
    }


    /**
     * Handle the /bind command to link a Telegram account to a user.
     *
     * @param string|int $chatId
     * @param string $text
     * @param string|null $username
     * @param string|int|null $telegramId
     * @return void
     */
    private function handleBindCommand($chatId, $text, $username, $telegramId)
    {
        // Extract the token from the command
        $parts = explode(' ', trim($text));

        if (count($parts) !== 2) {
            $this->telegramService->sendMessage($chatId, 'Неверный формат команды. Используйте: /bind <token>');
            return;
        }

        $token = $parts[1];

        // Find the binding link by token
        $bindingLink = TelegramBindingLink::findValidToken($token);

        if (!$bindingLink) {
            $this->telegramService->sendMessage($chatId, 'Недействительный или истекший токен. Пожалуйста, сгенерируйте новый токен в веб-интерфейсе.');
            return;
        }

        // Get the user associated with the token
        $user = $bindingLink->user;

        // Update user's telegram information
        $user->telegram_id = $telegramId;
        $user->telegram_username = $username;

        if ($user->save()) {
            // Mark the token as used
            $bindingLink->markAsUsed();

            $this->telegramService->sendMessage(
                $chatId,
                "✅ <b>Аккаунт успешно привязан!</b>\n\nВаш Telegram аккаунт теперь привязан к пользователю {$user->name} {$user->surname}."
            );

            Log::info('Telegram account linked', [
                'user_id' => $user->id,
                'telegram_id' => $telegramId,
                'telegram_username' => $username
            ]);
        } else {
            $this->telegramService->sendMessage($chatId, '❌ Ошибка при привязке аккаунта. Пожалуйста, попробуйте позже.');

            Log::error('Failed to link Telegram account', [
                'user_id' => $user->id,
                'telegram_id' => $telegramId,
                'telegram_username' => $username
            ]);
        }
    }
}
