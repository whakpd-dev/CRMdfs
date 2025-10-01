<?php

namespace App\Repositories;

use App\Models\Subdivision;
use Illuminate\Database\Eloquent\Collection;

class SubdivisionRepository
{
    /**
     * Get all subdivisions with their relationships.
     */
    public function getAllWithRelations(): Collection
    {
        return Subdivision::with(['parent', 'children', 'users'])
            ->ordered()
            ->get();
    }

    /**
     * Get tree structure starting from root with unlimited depth.
     */
    public function getTreeStructure(): Collection
    {
        return Subdivision::root()
            ->with(['children' => function ($query) {
                $query->with('children.children.children.children.children.children.children.children.children.children');
            }, 'users'])
            ->ordered()
            ->get();
    }

    /**
     * Find subdivision by ID with relationships.
     */
    public function findWithRelations(int $id): ?Subdivision
    {
        return Subdivision::with(['parent', 'children', 'users.roles'])
            ->find($id);
    }

    /**
     * Create a new subdivision.
     */
    public function create(array $data): Subdivision
    {
        return Subdivision::create($data);
    }

    /**
     * Update subdivision.
     */
    public function update(int $id, array $data): bool
    {
        return Subdivision::where('id', $id)->update($data);
    }

    /**
     * Delete subdivision.
     */
    public function delete(int $id): bool
    {
        $subdivision = Subdivision::find($id);
        if ($subdivision) {
            return $subdivision->delete();
        }
        return false;
    }

    /**
     * Get subdivisions by level.
     */
    public function getByLevel(int $level): Collection
    {
        return Subdivision::where('level', $level)
            ->ordered()
            ->get();
    }

    /**
     * Get children of a specific subdivision.
     */
    public function getChildren(int $parentId): Collection
    {
        return Subdivision::where('parent_id', $parentId)
            ->ordered()
            ->get();
    }

    /**
     * Get used colors at level 2.
     */
    public function getUsedColorsAtLevel2(): array
    {
        return Subdivision::where('level', 2)
            ->whereNotNull('color')
            ->pluck('color')
            ->toArray();
    }

    /**
     * Get next available order for a parent.
     */
    public function getNextOrder(?int $parentId): int
    {
        $maxOrder = Subdivision::where('parent_id', $parentId)
            ->max('order');
        
        return ($maxOrder ?? 0) + 1;
    }

    /**
     * Get subdivisions for dropdown (ordered alphabetically).
     */
    public function getForDropdown(): Collection
    {
        return Subdivision::orderBy('name')
            ->get()
            ->map(function ($subdivision) {
                return [
                    'id' => $subdivision->id,
                    'name' => $subdivision->ancestor_names,
                ];
            });
    }

    /**
     * Get subdivision with all users (including children).
     */
    public function getWithAllUsers(int $id): ?Subdivision
    {
        $subdivision = $this->findWithRelations($id);
        
        if ($subdivision) {
            $subdivision->load(['children.users.roles', 'children.children.users.roles']);
        }
        
        return $subdivision;
    }

    /**
     * Check if subdivision can be deleted (no users assigned).
     */
    public function canBeDeleted(int $id): bool
    {
        $subdivision = Subdivision::find($id);
        
        if (!$subdivision) {
            return false;
        }
        
        // Check if subdivision or any of its children have users
        $hasUsers = $subdivision->allUsers()->count() > 0;
        
        return !$hasUsers;
    }
}
