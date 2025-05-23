<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class TelegramWebhookController extends Controller
{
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
        
        if (!$chatId || !$text) {
            return;
        }

        // Process message based on content
        // Add your message handling logic here
        
        // Example: Log the message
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
}
