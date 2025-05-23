<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TelegramService
{
    /**
     * The Telegram Bot API URL.
     *
     * @var string
     */
    protected $apiUrl;

    /**
     * The Telegram Bot API token.
     *
     * @var string
     */
    protected $token;

    /**
     * Create a new Telegram service instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->token = config('services.telegram.bot_token');
        $this->apiUrl = "https://api.telegram.org/bot{$this->token}";
    }

    /**
     * Send a text message to a chat.
     *
     * @param string|int $chatId
     * @param string $text
     * @param array $options
     * @return array|null
     */
    public function sendMessage($chatId, $text, array $options = [])
    {
        $params = array_merge([
            'chat_id' => $chatId,
            'text' => $text,
            'parse_mode' => 'HTML',
        ], $options);

        return $this->sendRequest('sendMessage', $params);
    }

    /**
     * Send a request to the Telegram Bot API.
     *
     * @param string $method
     * @param array $params
     * @return array|null
     */
    protected function sendRequest($method, array $params = [])
    {
        try {
            $response = Http::post("{$this->apiUrl}/{$method}", $params);
            
            if ($response->successful()) {
                return $response->json();
            }
            
            Log::error('Telegram API error', [
                'method' => $method,
                'params' => $params,
                'response' => $response->json(),
            ]);
            
            return null;
        } catch (\Exception $e) {
            Log::error('Telegram API exception', [
                'method' => $method,
                'params' => $params,
                'exception' => $e->getMessage(),
            ]);
            
            return null;
        }
    }
}
