<?php

namespace App\Repositories\InternalNotification;

use App\Models\InternalNotification;
use App\Models\User;
use Illuminate\Support\Collection;

class EloquentInternalNotificationRepository implements InternalNotificationRepository
{
    public function __construct(private InternalNotification $model)
    {
    }

    public function create(User $user, string $typeCode, array $data = []): InternalNotification
    {
        return $this->model->newQuery()->create([
            'user_id'   => $user->id,
            'type_code' => $typeCode,
            'data'      => $data,
        ]);
    }

    public function latestForDropdown(User $user, int $limit = 6): Collection
    {
        return $this->model->newQuery()
            ->where('user_id', $user->id)
            ->latest()
            ->limit($limit)
            ->get();
    }

    public function markRead(InternalNotification $notification): void
    {
        if (!$notification->read_at) {
            $notification->read_at = now();
            $notification->save();
        }
    }

    public function markAllRead(User $user): void
    {
        $this->model->newQuery()
            ->where('user_id', $user->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }

    public function unreadCount(User $user): int
    {
        return $this->model->newQuery()
            ->where('user_id', $user->id)
            ->whereNull('read_at')
            ->count();
    }
}
