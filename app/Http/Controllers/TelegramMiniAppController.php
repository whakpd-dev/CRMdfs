<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;

class TelegramMiniAppController extends Controller
{
    public function auth(Request $request)
    {
        $initData = $request->input('initData', '');

        if (empty($initData)) {
            return response()->json(['success' => false, 'error' => 'No initData'], 400);
        }

        $user = $this->authenticateFromInitData($initData);

        if (!$user) {
            return response()->json(['success' => false, 'error' => 'Authentication failed'], 401);
        }

        Auth::login($user);

        return response()->json([
            'success' => true,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'surname' => $user->surname,
            ],
            'redirect' => route('tma.dashboard'),
        ]);
    }

    public function entry()
    {
        if (Auth::check()) {
            return redirect()->route('tma.dashboard');
        }
        return view('tma.entry');
    }

    public function dashboard()
    {
        return view('tma.dashboard');
    }

    public function tasks(Request $request)
    {
        return view('tma.tasks');
    }

    private function authenticateFromInitData(string $initData): ?User
    {
        $botToken = config('services.telegram.bot_token');

        if (empty($botToken)) {
            return null;
        }

        parse_str($initData, $data);

        if (!isset($data['hash'])) {
            return null;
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
            return null;
        }

        if (isset($data['auth_date']) && time() - (int)$data['auth_date'] > 86400) {
            return null;
        }

        if (!isset($data['user'])) {
            return null;
        }

        $tgUser = json_decode($data['user'], true);

        if (!$tgUser || !isset($tgUser['id'])) {
            return null;
        }

        return User::where('telegram_id', $tgUser['id'])->first();
    }
}
