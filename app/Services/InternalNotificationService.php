<?php

namespace App\Services;

use App\Models\User;
use App\Models\InternalNotification;
use App\Repositories\InternalNotification\InternalNotificationRepository;
use Illuminate\Support\Collection;

class InternalNotificationService
{
    public function __construct(
        private InternalNotificationRepository $repository,
        private NotificationService $settingsService,
    ) {
    }

    /**
     * Create notifications for all users that want this type.
     *
     * @param iterable<int,User> $users
     */
    public function notifyUsers(iterable $users, string $typeCode, array $data = []): void
    {
        foreach ($users as $user) {
            if (!$user) {
                continue;
            }
            if ($this->settingsService->userWantsNotification($user, $typeCode)) {
                $this->repository->create($user, $typeCode, $data);
            }
        }
    }

    /**
     * Latest notifications for navbar dropdown.
     */
    public function latestForDropdown(User $user, int $limit = 6): Collection
    {
        return $this->repository->latestForDropdown($user, $limit);
    }

    public function unreadCount(User $user): int
    {
        return $this->repository->unreadCount($user);
    }

    public function markViewed(InternalNotification $notification): void
    {
        $this->repository->markRead($notification);
    }

    public function markAllViewed(User $user): void
    {
        $this->repository->markAllRead($user);
    }
}
