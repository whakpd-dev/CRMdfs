<?php

namespace App\Services;

use App\Models\Subdivision;
use App\Repositories\SubdivisionRepository;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\Eloquent\Collection;
use Exception;

class SubdivisionService
{
    protected SubdivisionRepository $repository;

    public function __construct(SubdivisionRepository $repository)
    {
        $this->repository = $repository;
    }

    /**
     * Get tree structure for display.
     */
    public function getTreeStructure(): Collection
    {
        return $this->repository->getTreeStructure();
    }

    /**
     * Create a new subdivision.
     */
    public function createSubdivision(array $data): Subdivision
    {
        // Determine level based on parent
        if (isset($data['parent_id'])) {
            $parent = Subdivision::find($data['parent_id']);
            if (!$parent) {
                throw new Exception('Родительское подразделение не найдено');
            }

            $data['level'] = $parent->level + 1;
        } else {
            $data['level'] = 1;
        }

        // Assign colors based on level
        if ($data['level'] === 1) {
            // Root node always gets the reserved gold color
            $data['color'] = config('subdivision_colors')[0]; // #FFD700
        } elseif ($data['level'] === 2) {
            $data['color'] = $this->getNextAvailableColor();
        }
        // Level 3+ subdivisions don't get a color (they inherit from Level 2 ancestor)

        // Set order
        $data['order'] = $this->repository->getNextOrder($data['parent_id'] ?? null);

        return $this->repository->create($data);
    }

    /**
     * Get next available color for level 2 subdivisions.
     * If all palette colors are used, generate a random unused color.
     */
    protected function getNextAvailableColor(): string
    {
        $availableColors = config('subdivision_colors');
        $usedColors = $this->repository->getUsedColorsAtLevel2();

        // Remove the first color (reserved for root)
        array_shift($availableColors);

        $availableColors = array_diff($availableColors, $usedColors);

        if (empty($availableColors)) {
            // Generate a random color that's not already used
            return $this->generateRandomUnusedColor($usedColors);
        }

        return array_values($availableColors)[0];
    }

    /**
     * Generate a random color that's not already in use.
     */
    protected function generateRandomUnusedColor(array $usedColors): string
    {
        $maxAttempts = 100;
        $attempt = 0;

        do {
            // Generate random RGB values
            $r = mt_rand(50, 255); // Avoid too dark colors
            $g = mt_rand(50, 255);
            $b = mt_rand(50, 255);

            $color = sprintf('#%02X%02X%02X', $r, $g, $b);
            $attempt++;

            if (!in_array($color, $usedColors)) {
                return $color;
            }
        } while ($attempt < $maxAttempts);

        // Fallback: return a random color even if it might be duplicate
        return sprintf('#%02X%02X%02X', mt_rand(50, 255), mt_rand(50, 255), mt_rand(50, 255));
    }

    /**
     * Update subdivision.
     */
    public function updateSubdivision(int $id, array $data): bool
    {
        // Don't allow changing parent_id or level after creation
        unset($data['parent_id'], $data['level'], $data['color']);

        return $this->repository->update($id, $data);
    }

    /**
     * Delete subdivision.
     */
    public function deleteSubdivision(int $id): bool
    {
        $subdivision = $this->repository->findWithRelations($id);
        if (!$subdivision) {
            throw new Exception('Подразделение не найдено');
        }

        if (!$this->repository->canBeDeleted($id)) {
            throw new Exception('Нельзя удалить подразделение, к которому привязаны пользователи');
        }

        // Handle children inheritance before deletion
        $children = $subdivision->children;
        if ($children->isNotEmpty()) {
            foreach ($children as $child) {
                // Move children to the parent of the deleted subdivision
                // If deleted subdivision has no parent, children become root (parent_id = null)
                $child->parent_id = $subdivision->parent_id;
                $child->save();
            }
        }

        return $this->repository->delete($id);
    }

    /**
     * Get subdivision details with users.
     */
    public function getSubdivisionDetails(int $id): array
    {
        $subdivision = $this->repository->getWithAllUsers($id);

        if (!$subdivision) {
            throw new Exception('Подразделение не найдено');
        }

        $allUsers = $subdivision->allUsers();
        $headUser = $allUsers->first(function ($user) {
            return $user->roles->contains('name', 'Руководитель отдела');
        });

        return [
            'subdivision' => $subdivision,
            'head_user' => $headUser,
            'users' => $allUsers->map(function ($user) {
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'surname' => $user->surname,
                    'position' => $user->position,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'role' => $user->getHighestPriorityRole()?->name ?? 'Без роли',
                ];
            }),
            'total_count' => $allUsers->count(),
        ];
    }

    /**
     * Get subdivisions for dropdown.
     */
    public function getForDropdown(): array
    {
        return $this->repository->getForDropdown();
    }

    /**
     * Build tree data for Treant.js.
     */
    public function buildTreeantData(): array
    {
        // Get tree structure (root nodes with children)
        $treeStructure = $this->getTreeStructure();
        
        // Get ALL subdivisions to calculate max level correctly
        $allSubdivisions = $this->repository->getAllWithRelations();

        if ($treeStructure->isEmpty()) {
            // Create default root node
            return [
                'chart' => [
                    'container' => '#subdivision-tree',
                    'rootOrientation' => 'NORTH',
                    'nodeAlign' => 'CENTER',
                    'connectors' => [
                        'type' => 'step'
                    ],
                    'node' => [
                        'HTMLclass' => 'subdivision-node'
                    ]
                ],
                'nodeStructure' => [
                    'text' => [
                        'name' => 'Leadership2',
                        'title' => 'Root'
                    ],
                    'HTMLclass' => 'subdivision-node root-node',
                    'HTMLid' => 'root-node',
                    'children' => []
                ]
            ];
        }

        $rootNode = $treeStructure->first();

        // Find the deepest level that has children whose children are all leaf nodes
        // (parents of the absolute deepest level)
        $maxLevel = $allSubdivisions->max('level');
        $deepestParentLevel = $maxLevel - 1; // Parents of the deepest level
        
        // But make sure there are actually nodes at that level with children
        $hasNodesAtLevel = $allSubdivisions->where('level', $deepestParentLevel)
            ->filter(function ($subdivision) {
                return $subdivision->children->isNotEmpty();
            })->isNotEmpty();
            
        if (!$hasNodesAtLevel && $deepestParentLevel > 1) {
            // If no nodes at that level have children, go one level up
            $deepestParentLevel--;
        }

        return [
            'chart' => [
                'container' => '#subdivision-tree',
                'rootOrientation' => 'NORTH',
                'nodeAlign' => 'CENTER',
                // 'animateOnInit' => true,
                'connectors' => [
                    'type' => 'step'
                ],
                'node' => [
                    'HTMLclass' => 'subdivision-node',
                    'collapsable' => true
                ],
                // 'animation' => [
                //     'nodeAnimation' => 'linear',
                //     'nodeSpeed' => 450,
                //     'connectorsAnimation' => 'linear',
                //     'connectorsSpeed' => 450
                // ]
            ],
            'nodeStructure' => $this->buildNodeStructure($rootNode, $deepestParentLevel)
        ];
    }

    /**
     * Build node structure recursively for Treant.js.
     */
    protected function buildNodeStructure(Subdivision $subdivision, int $deepestParentLevel): array
    {
        $node = [
            'text' => [
                'name' => $subdivision->name,
            ],
            'HTMLclass' => 'subdivision-node level-' . $subdivision->level,
            'HTMLid' => 'subdivision-' . $subdivision->id,
        ];

        // Add color styling
        $colorClass = $this->getColorClass($subdivision->effective_color);
        $node['HTMLclass'] .= ' colored-node ' . $colorClass;

        // Check if node has children
        $hasChildren = $subdivision->children->isNotEmpty();

        // Add children recursively
        if ($hasChildren) {
            $node['children'] = [];
            foreach ($subdivision->children as $child) {
                $node['children'][] = $this->buildNodeStructure($child, $deepestParentLevel);
            }

            // Collapse only nodes at the deepest parent level by default
            if ($subdivision->level === $deepestParentLevel) {
                $node['collapsed'] = true;
                Log::info("Setting collapsed=true for: {$subdivision->name} (level {$subdivision->level})");
            }
        }

        return $node;
    }

    /**
     * Get CSS class name for a given color.
     */
    protected function getColorClass(string $color): string
    {
        // Convert hex color to a safe CSS class name
        $className = 'subdivision-color-' . str_replace('#', '', strtolower($color));
        return $className;
    }

    /**
     * Move subdivision to a new parent.
     */
    public function moveSubdivision(int $subdivisionId, ?int $newParentId): bool
    {
        $subdivision = Subdivision::find($subdivisionId);

        if (!$subdivision) {
            throw new Exception('Подразделение не найдено');
        }

        // Cannot move root subdivision
        if ($subdivision->level === 1) {
            throw new Exception('Нельзя переместить корневое подразделение');
        }

        // Prevent moving to itself or its descendants
        if ($newParentId && $this->repository->isDescendant($subdivisionId, $newParentId)) {
            throw new Exception('Нельзя переместить подразделение в свое дочернее подразделение');
        }

        // Determine new level
        $newLevel = 1;
        if ($newParentId) {
            $newParent = Subdivision::find($newParentId);
            if (!$newParent) {
                throw new Exception('Новое родительское подразделение не найдено');
            }
            $newLevel = $newParent->level + 1;
        }

        // Update parent and level
        $subdivision->parent_id = $newParentId;
        $subdivision->level = $newLevel;

        // Handle color reassignment based on new level
        if ($newLevel === 2) {
            // Moving to level 2 - assign a new color
            $subdivision->color = $this->getNextAvailableColor();
        } elseif ($newLevel === 1) {
            // Moving to root level (shouldn't happen, but handle it)
            $subdivision->color = config('subdivision_colors')[0]; // Gold
        } else {
            // Level 3+ - clear color (will inherit from level 2 ancestor)
            $subdivision->color = null;
        }

        $subdivision->save();

        // Update all descendants' levels and colors recursively
        $this->updateDescendantsAfterMove($subdivision);

        return true;
    }

    /**
     * Update descendants' levels and colors after moving a subdivision.
     */
    protected function updateDescendantsAfterMove(Subdivision $subdivision): void
    {
        foreach ($subdivision->children as $child) {
            $child->level = $subdivision->level + 1;

            // Update color based on new level
            if ($child->level === 2) {
                // If child becomes level 2, it needs its own color
                if (!$child->color) {
                    $child->color = $this->getNextAvailableColor();
                }
            } elseif ($child->level > 2) {
                // Level 3+ should not have their own color
                $child->color = null;
            }

            $child->save();

            // Recursively update descendants
            $this->updateDescendantsAfterMove($child);
        }
    }

    /**
     * Get hierarchical dropdown data for move operation.
     */
    public function getHierarchicalDropdownData(?int $excludeId = null): array
    {
        return $this->repository->getHierarchicalDropdownData($excludeId);
    }
}
