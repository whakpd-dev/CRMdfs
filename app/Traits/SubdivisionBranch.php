<?php

namespace App\Traits;

use App\Models\Subdivision;
use App\Models\User;

/**
 * Determines the top-level branch (direct child of org root) for a user's subdivision.
 * Used for visibility: colleagues under the same branch see each other's events.
 */
trait SubdivisionBranch
{
    protected function getBranchId(User $user): ?int
    {
        $subdivision = $user->subdivision;
        if (! $subdivision) {
            return null;
        }

        return $this->resolveBranchKey($subdivision);
    }

    /**
     * Walk up the subdivision tree until we find the direct child of the root node.
     */
    protected function resolveBranchKey(Subdivision $subdivision): int
    {
        $current = $subdivision;
        while (true) {
            $parent = $current->parent;
            if ($parent === null) {
                return $current->id;
            }
            if ($parent->parent_id === null) {
                return $current->id;
            }
            $current = $parent;
        }
    }

    protected function shouldReceiveBranchNotice(User $recipient, ?int $targetBranchId): bool
    {
        if ($recipient->hasRole('Super-Admin') || $recipient->hasRole('Администратор') || $recipient->hasRole('Руководитель компании')) {
            return true;
        }

        if ($targetBranchId === null) {
            return false;
        }

        $recipientBranchId = $this->getBranchId($recipient);

        return $recipientBranchId !== null && $recipientBranchId === $targetBranchId;
    }

    /**
     * Get all user IDs visible to the given user based on subdivision branch.
     * Admins and Руководитель компании see all (returns null).
     */
    protected function getBranchVisibleUserIds(User $user): ?array
    {
        if ($user->hasRole('Super-Admin') || $user->hasRole('Администратор') || $user->hasRole('Руководитель компании')) {
            return null;
        }

        $branchId = $this->getBranchId($user);
        if ($branchId === null) {
            return [$user->id];
        }

        $branch = Subdivision::with('descendants')->find($branchId);
        if (! $branch) {
            return [$user->id];
        }

        return $this->collectSubdivisionUserIds($branch);
    }

    protected function collectSubdivisionUserIds(Subdivision $node): array
    {
        $ids = $node->users()->pluck('id')->all();

        foreach ($node->children as $child) {
            $ids = array_merge($ids, $this->collectSubdivisionUserIds($child));
        }

        return array_values(array_unique($ids));
    }
}
