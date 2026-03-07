<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;

class TelegramMiniAppAuth
{
    public function handle(Request $request, Closure $next)
    {
        if (Auth::check()) {
            return $next($request);
        }

        if ($request->hasHeader('X-Telegram-Init-Data') || $request->has('tg_init_data')) {
            $initData = $request->header('X-Telegram-Init-Data') ?: $request->input('tg_init_data');
            $user = $this->authenticateFromInitData($initData);

            if ($user) {
                Auth::login($user);
                return $next($request);
            }
        }

        if ($request->expectsJson()) {
            return response()->json(['error' => 'Telegram auth failed'], 401);
        }

        return redirect()->route('login');
    }

    private function authenticateFromInitData(string $initData): ?User
    {
        if (!$this->validateInitData($initData)) {
            return null;
        }

        $data = $this->parseInitData($initData);

        if (!isset($data['user'])) {
            return null;
        }

        $tgUser = json_decode($data['user'], true);

        if (!$tgUser || !isset($tgUser['id'])) {
            return null;
        }

        return User::where('telegram_id', $tgUser['id'])->first();
    }

    private function validateInitData(string $initData): bool
    {
        $botToken = config('services.telegram.bot_token');

        if (empty($botToken)) {
            return false;
        }

        parse_str($initData, $data);

        if (!isset($data['hash'])) {
            return false;
        }

        $hash = $data['hash'];
        unset($data['hash']);

        ksort($data);

        $checkString = collect($data)
            ->map(fn($value, $key) => "$key=$value")
            ->implode("\n");

        $secretKey = hash_hmac('sha256', $botToken, 'WebAppData', true);
        $calculatedHash = bin2hex(hash_hmac('sha256', $checkString, $secretKey, true));

        if (!hash_equals($calculatedHash, $hash)) {
            return false;
        }

        if (isset($data['auth_date'])) {
            $authDate = (int) $data['auth_date'];
            if (time() - $authDate > 86400) {
                return false;
            }
        }

        return true;
    }

    private function parseInitData(string $initData): array
    {
        parse_str($initData, $data);
        return $data;
    }
}
