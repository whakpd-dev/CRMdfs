<?php

namespace App\Services;

use App\Models\Subdivision;
use App\Repositories\SubdivisionRepository;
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

            if (!$parent->canHaveChildren()) {
                throw new Exception('Данное подразделение не может иметь дочерние элементы');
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

        // Set order
        $data['order'] = $this->repository->getNextOrder($data['parent_id'] ?? null);

        return $this->repository->create($data);
    }

    /**
     * Get next available color for level 2 subdivisions.
     */
    protected function getNextAvailableColor(): string
    {
        $availableColors = config('subdivision_colors');
        $usedColors = $this->repository->getUsedColorsAtLevel2();

        // Remove the first color (reserved for root)
        array_shift($availableColors);

        $availableColors = array_diff($availableColors, $usedColors);

        if (empty($availableColors)) {
            throw new Exception('Все доступные цвета исчерпаны. Максимальное количество подразделений второго уровня: 29');
        }

        return array_values($availableColors)[0];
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
    public function getForDropdown(): Collection
    {
        return $this->repository->getForDropdown();
    }

    /**
     * Build tree data for Treant.js.
     */
    public function buildTreeantData(): array
    {
        $subdivisions = $this->getTreeStructure();

        if ($subdivisions->isEmpty()) {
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

        $rootNode = $subdivisions->first();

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
            'nodeStructure' => $this->buildNodeStructure($rootNode)
        ];
    }

    /**
     * Build node structure recursively for Treant.js.
     */
    protected function buildNodeStructure(Subdivision $subdivision): array
    {
        $node = [
            'text' => [
                'name' => $subdivision->name,
                // 'title' => $subdivision->level === 1 ? 'Leadership' : 'Department'
            ],
            'HTMLclass' => 'subdivision-node level-' . $subdivision->level,
            'HTMLid' => 'subdivision-' . $subdivision->id,
        ];

        // Add color styling for levels 2 and 3
        // if ($subdivision->level >= 2) {
        $colorClass = $this->getColorClass($subdivision->effective_color);
        $node['HTMLclass'] .= ' colored-node ' . $colorClass;
        // }

        // Add children
        if ($subdivision->children->isNotEmpty()) {
            $node['children'] = [];
            foreach ($subdivision->children as $child) {
                $node['children'][] = $this->buildNodeStructure($child);
            }

            // Stack level 3 children vertically
            if ($subdivision->level === 2) {
                $node['stackChildren'] = true;
            }
        }

        return $node;
    }

    /**
     * Check if more subdivisions can be created at level 2.
     */
    public function canCreateLevel2Subdivision(): bool
    {
        $usedColors = $this->repository->getUsedColorsAtLevel2();
        $availableColors = config('subdivision_colors');

        // Remove the first color (reserved for root)
        array_shift($availableColors);

        return count($usedColors) < count($availableColors);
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
}
