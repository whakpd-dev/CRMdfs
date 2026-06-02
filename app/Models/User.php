<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Permission\Traits\HasRoles;
use Illuminate\Support\Str;
use RuntimeException;

class User extends Authenticatable implements HasMedia
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles, InteractsWithMedia, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'middle_name',
        'surname',
        'username',
        'email',
        'phone',
        'password',
        'birth_date',
        'date_of_entry',
        'position',
        'telegram_username',
        'telegram_id',
        'subdivision_id'
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'birth_date' => 'date',
        'date_of_entry' => 'date',
    ];


    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('users')
            ->useDisk('users')
            ->singleFile();
    }

    /**
     * Set the user's birth date.
     *
     * @param  string  $value
     * @return void
     */
    public function setBirthDateAttribute($value)
    {
        if ($value) {
            $this->attributes['birth_date'] = date('Y-m-d', strtotime($value));
        }
    }

    /**
     * Set the user's date of entry.
     *
     * @param  string  $value
     * @return void
     */
    public function setDateOfEntryAttribute($value)
    {
        if ($value) {
            // Handle d.m.Y format (e.g., 1.9.2025)
            if (preg_match('/^\d{1,2}\.\d{1,2}\.\d{4}$/', $value)) {
                $parts = explode('.', $value);
                $this->attributes['date_of_entry'] = sprintf('%04d-%02d-%02d', $parts[2], $parts[1], $parts[0]);
            } else {
                $this->attributes['date_of_entry'] = date('Y-m-d', strtotime($value));
            }
        }
    }

    /**
     * Add an image to the user's media collection.
     * 
     * @param string|UploadedFile $image Image data (base64 string or uploaded file)
     * @return void
     * @throws RuntimeException
     */
    public function addImage($image): void
    {
        if (is_string($image) && str_starts_with($image, 'data:image')) {
            // Extract MIME type and base64 data
            if (!preg_match('/^data:image\/(jpeg|png);base64,/', $image, $matches)) {
                throw new RuntimeException('Invalid image format. Only JPEG and PNG are supported.');
            }

            $extension = $matches[1];
            if ($extension === 'jpeg') {
                $extension = 'jpg';
            }

            // Generate filename
            $filename = Str::random(10) . '.' . $extension;

            try {
                // Extract and validate base64 data
                $base64_data = substr($image, strpos($image, ',') + 1);
                $image_data = base64_decode($base64_data, true);

                if ($image_data === false) {
                    throw new RuntimeException('Invalid base64 data');
                }

                // Create a temporary file in storage
                Storage::disk('local')->put('temp/' . $filename, $image_data);
                $temp_path = storage_path('app/temp/' . $filename);

                // Add to media collection
                $this->addMedia($temp_path)
                    ->usingName(pathinfo($filename, PATHINFO_FILENAME))
                    ->usingFileName($filename)
                    ->toMediaCollection('users');

                // Clean up
                Storage::disk('local')->delete('temp/' . $filename);
            } catch (\Exception $e) {
                // Clean up on error
                Storage::disk('local')->delete('temp/' . $filename);
                throw new RuntimeException('Ошибка при загрузке изображения: ' . $e->getMessage());
            }
        } elseif ($image instanceof UploadedFile) {
            // Handle uploaded file
            if (!in_array($image->getClientMimeType(), ['image/jpeg', 'image/png'])) {
                throw new RuntimeException('Формат изображения должен быть JPEG или PNG.');
            }

            $extension = $image->getClientOriginalExtension();
            if (strtolower($extension) === 'jpeg') {
                $extension = 'jpg';
            }

            $filename = Str::random(10) . '.' . $extension;

            $this->addMedia($image)
                ->usingName(pathinfo($filename, PATHINFO_FILENAME))
                ->usingFileName($filename)
                ->toMediaCollection('users');
        } else {
            throw new RuntimeException('Формат изображения должен быть JPEG или PNG.');
        }
    }

    public function departments()
    {
        return $this->belongsToMany(Department::class);
    }

    /**
     * Get the subdivision that the user belongs to.
     */
    public function subdivision(): BelongsTo
    {
        return $this->belongsTo(Subdivision::class);
    }

    /**
     * Get the telegram binding links for the user.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function telegramBindingLinks(): HasMany
    {
        return $this->hasMany(TelegramBindingLink::class);
    }

    /**
     * Notification settings override relation.
     */
    public function notificationSettings(): HasMany
    {
        return $this->hasMany(UserNotificationSetting::class);
    }

    /**
     * Top-level org branches whose birthdays the user wants to see / be notified about.
     */
    public function birthdayBranches(): BelongsToMany
    {
        return $this->belongsToMany(Subdivision::class, 'user_birthday_branches');
    }

    public function accessSettings(): HasMany
    {
        return $this->hasMany(AccessSetting::class);
    }

    /**
     * Get the user's highest priority role
     * 
     * @return \Spatie\Permission\Models\Role|null
     */
    public function getHighestPriorityRole()
    {
        $priority = [
            'Руководитель компании',
            'Руководитель отдела',
            'Администратор',
            'Сотрудник',
            'Super-Admin'
        ];

        return $this->roles->sortBy(function ($role) use ($priority) {
            $index = array_search($role->name, $priority);
            return $index !== false ? $index : count($priority);
        })->first();
    }

    /**
     * Check if the user has individual access settings that differ from their highest priority role
     * 
     * @return bool
     */
    public function hasIndividualAccessSettings(): bool
    {
        // If user has no access settings, they definitely don't have individual settings
        if ($this->accessSettings->isEmpty()) {
            return false;
        }


        // Get user's highest priority role
        $role = $this->getHighestPriorityRole();
        if (!$role) {
            // If user has access settings but no role, settings are considered individual
            return $this->accessSettings->where('value', true)->isNotEmpty();
        }

        // Get user's settings as an associative array
        $userSettings = $this->accessSettings->pluck('value', 'setting_name')->toArray();

        // Get role's settings
        $roleSettings = app(\App\Services\AccessSettingService::class)->getRoleSettings($role->id)['settings'];
        $roleSettingsMap = [];
        foreach ($roleSettings as $setting) {
            $roleSettingsMap[$setting['name']] = $setting['value'];
        }

        // Compare settings - if any user setting is different from role setting, it's individual
        foreach ($userSettings as $settingName => $value) {
            $roleValue = $roleSettingsMap[$settingName] ?? false;
            if ($value != $roleValue) {
                return true;
            }
        }

        // All user settings match role settings
        return false;
    }

    public function isManagerOf(User $target): bool
    {
        if (! $this->hasRole('Руководитель отдела') && ! $this->hasRole('Руководитель компании') && ! $this->hasRole('Super-Admin') && ! $this->hasRole('Администратор')) {
            return false;
        }

        // Руководитель отдела не управляет задачами других руководителей в своём поддереве.
        if ($this->hasRole('Руководитель отдела')
            && ! $this->hasRole('Руководитель компании')
            && ! $this->hasRole('Super-Admin')
            && ! $this->hasRole('Администратор')) {
            if ($target->hasRole('Руководитель отдела') || $target->hasRole('Руководитель компании')) {
                return false;
            }
        }

        $subdivision = $this->subdivision;
        if (! $subdivision) {
            return false;
        }
        $subordinateIds = $subdivision->allUsers()->pluck('id')->toArray();

        return in_array($target->id, $subordinateIds);
    }

    /**
     * Generate a new telegram binding link for the user.
     *
     * @param int $expiresInMinutes
     * @return TelegramBindingLink
     */
    public function generateTelegramBindingLink(int $expiresInMinutes = 60): TelegramBindingLink
    {
        return TelegramBindingLink::generateForUser($this->id, $expiresInMinutes);
    }
}
