<?php

namespace App\Repositories\InternalNotification;

use App\Models\InternalNotification;
use App\Models\User;
use Illuminate\Support\Collection;

interface InternalNotificationRepository
{
    /**
     * Create a notification row for a single user.
     */
    public function create(User $user, string $typeCode, array $data = []): InternalNotification;

    /**
     * Latest notifications for the navbar dropdown.
     *
     * @return Collection<int,InternalNotification>
     */
    public function latestForDropdown(User $user, int $limit = 6): Collection;

    /**
     * Mark a single notification as read.
     */
    public function markRead(InternalNotification $notification): void;

    /**
     * Mark all notifications of a user as read.
     */
    public function markAllRead(User $user): void;

    /**
     * Count unread notifications of the user.
     */
    public function unreadCount(User $user): int;
}
