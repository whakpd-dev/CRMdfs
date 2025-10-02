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
    public function getForDropdown(): array
    {
        return Subdivision::orderBy('name')
            ->get()
            ->map(function ($subdivision) {
                return [
                    'id' => $subdivision->id,
                    'name' => $subdivision->ancestor_names,
                ];
            })
            ->toArray();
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

    /**
     * Check if a subdivision is a descendant of another.
     */
    public function isDescendant(int $parentId, int $childId): bool
    {
        $child = Subdivision::find($childId);

        while ($child && $child->parent_id) {
            if ($child->parent_id == $parentId) {
                return true;
            }
            $child = $child->parent;
        }

        return false;
    }

    /**
     * Get all descendants of a subdivision.
     */
    public function getDescendantIds(int $subdivisionId): array
    {
        $subdivision = Subdivision::find($subdivisionId);
        
        if (!$subdivision) {
            return [];
        }

        $descendantIds = [];
        $this->collectDescendantIds($subdivision, $descendantIds);
        
        return $descendantIds;
    }

    /**
     * Recursively collect descendant IDs.
     */
    private function collectDescendantIds(Subdivision $subdivision, array &$descendantIds): void
    {
        foreach ($subdivision->children as $child) {
            $descendantIds[] = $child->id;
            $this->collectDescendantIds($child, $descendantIds);
        }
    }

    /**
     * Get hierarchical dropdown data with indentation.
     */
    public function getHierarchicalDropdownData(?int $excludeId = null): array
    {
        $subdivisions = Subdivision::with('parent')->get();
        return $this->buildHierarchicalDropdownData($subdivisions, null, 0, $excludeId);
    }

    /**
     * Build hierarchical dropdown data recursively.
     */
    private function buildHierarchicalDropdownData($subdivisions, ?int $parentId, int $level, ?int $excludeId): array
    {
        $result = [];

        foreach ($subdivisions as $subdivision) {
            if ($subdivision->parent_id == $parentId) {
                // Skip excluded subdivision and its descendants
                if ($excludeId && $subdivision->id == $excludeId) {
                    continue;
                }

                $prefix = str_repeat('— ', $level);
                $result[] = [
                    'id' => $subdivision->id,
                    'name' => $prefix . $subdivision->name,
                    'level' => $subdivision->level
                ];

                $children = $this->buildHierarchicalDropdownData($subdivisions, $subdivision->id, $level + 1, $excludeId);
                $result = array_merge($result, $children);
            }
        }

        return $result;
    }
}
