<?php

namespace App\Traits;

use App\Models\Subdivision;
use Illuminate\Support\Collection;

trait SubdivisionAccess
{
    protected function isAdmin(): bool
    {
        $user = auth()->user();
        return $user && ($user->hasRole('Super-Admin') || $user->hasRole('Администратор'));
    }

    /**
     * Get IDs of users visible to the current user based on subdivision tree.
     * Returns null for admins (no restriction).
     */
    protected function getVisibleUserIds(): ?array
    {
        if ($this->isAdmin()) {
            return null;
        }

        $user = auth()->user();
        $subdivision = $user->subdivision;

        if (!$subdivision) {
            return [$user->id];
        }

        $rootAncestor = $subdivision->root_ancestor;
        return $rootAncestor->allUsers()->pluck('id')->toArray();
    }

    /**
     * Get subdivisions visible to the current user.
     */
    protected function getVisibleSubdivisions(): Collection
    {
        if ($this->isAdmin()) {
            return Subdivision::ordered()->get();
        }

        $user = auth()->user();
        $subdivision = $user->subdivision;

        if (!$subdivision) {
            return collect();
        }

        $root = $subdivision->root_ancestor;
        return $this->flattenSubdivisionTree($root);
    }

    /**
     * Flatten a subdivision node + all descendants into a single collection.
     */
    private function flattenSubdivisionTree(Subdivision $node): Collection
    {
        $result = collect([$node]);
        foreach ($node->children as $child) {
            $result = $result->merge($this->flattenSubdivisionTree($child));
        }
        return $result;
    }

    /**
     * Apply visible user filter to a query builder.
     * Adds whereIn('user_id', ...) for non-admins.
     */
    protected function applyVisibleUsersFilter($query, string $column = 'user_id')
    {
        $visibleIds = $this->getVisibleUserIds();
        if ($visibleIds !== null) {
            $query->whereIn($column, $visibleIds);
        }
        return $query;
    }
}
