<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Carbon\Carbon;

class TelegramBindingLink extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'token',
        'is_used',
        'expires_at',
        'used_at',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'is_used' => 'boolean',
        'expires_at' => 'datetime',
        'used_at' => 'datetime',
    ];

    /**
     * Get the user that owns the binding link.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Generate a new binding token for a user.
     *
     * @param int $userId
     * @param int $expiresInMinutes
     * @return static
     */
    public static function generateForUser(int $userId, int $expiresInMinutes = 60): self
    {
        // Invalidate any existing tokens for this user
        self::where('user_id', $userId)
            ->where('is_used', false)
            ->where('expires_at', '>', now())
            ->update(['is_used' => true]);

        // Create a new token
        return self::create([
            'user_id' => $userId,
            'token' => Str::random(32),
            'expires_at' => Carbon::now()->addMinutes($expiresInMinutes),
        ]);
    }

    /**
     * Check if the token is valid (not used and not expired).
     *
     * @return bool
     */
    public function isValid(): bool
    {
        return !$this->is_used && $this->expires_at > Carbon::now();
    }

    /**
     * Mark the token as used.
     *
     * @return bool
     */
    public function markAsUsed(): bool
    {
        if (!$this->isValid()) {
            return false;
        }

        $this->is_used = true;
        $this->used_at = Carbon::now();
        return $this->save();
    }

    /**
     * Find a valid token.
     *
     * @param string $token
     * @return static|null
     */
    public static function findValidToken(string $token): ?self
    {
        return self::where('token', $token)
            ->where('is_used', false)
            ->where('expires_at', '>', Carbon::now())
            ->first();
    }
}
