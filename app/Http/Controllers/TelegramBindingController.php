<?php

namespace App\Http\Controllers;

use App\Models\TelegramBindingLink;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TelegramBindingController extends Controller
{
    /**
     * Get current user's Telegram binding status (for refreshing UI after bind).
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function status()
    {
        $user = User::find(Auth::id());
        return response()->json([
            'telegram_username' => $user->telegram_username,
            'telegram_id' => $user->telegram_id,
            'bound' => !empty($user->telegram_id),
        ]);
    }

    /**
     * Generate a new telegram binding link for the authenticated user.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function generateLink()
    {
        $user = User::find(Auth::id());
        $link = $user->generateTelegramBindingLink();

        return response()->json([
            'success' => true,
            'token' => $link->token,
            'expires_at' => $link->expires_at->toIso8601String()
        ]);
    }

    /**
     * Validate a telegram binding token and associate the telegram account with the user.
     * This method would be called by your Telegram bot.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function validateToken(Request $request)
    {
        $request->validate([
            'token' => 'required|string',
            'telegram_id' => 'required|string',
            'telegram_username' => 'required|string',
        ]);

        $token = $request->input('token');
        $telegramId = $request->input('telegram_id');
        $telegramUsername = $request->input('telegram_username');

        // Find the valid token
        $bindingLink = TelegramBindingLink::findValidToken($token);

        if (!$bindingLink) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid or expired token'
            ], 400);
        }

        // Get the user associated with the token
        $user = $bindingLink->user;

        // Update user's telegram information
        $user->telegram_id = $telegramId;
        $user->telegram_username = $telegramUsername;
        $user->save();

        // Mark the token as used
        $bindingLink->markAsUsed();

        return response()->json([
            'success' => true,
            'message' => 'Telegram account successfully linked',
            'user_id' => $user->id
        ]);
    }
}
