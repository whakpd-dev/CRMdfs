<?php

namespace App\Traits;

use App\Models\Department;
use App\Models\Subdivision;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

trait SubdivisionAccess
{
    protected function isAdmin(): bool
    {
        $user = auth()->user();

        return $user && ($user->hasRole('Super-Admin') || $user->hasRole('Администратор'));
    }

    /**
     * Глобальный охват задач и аналитики (как у администратора по данным).
     */
    protected function hasGlobalTaskAndAnalyticsScope(): bool
    {
        $user = auth()->user();

        return (bool) ($user && $user->hasRole('Руководитель компании'));
    }

    /**
     * Доступ к странице оргструктуры (просмотр): руководители и админы.
     */
    protected function canAccessSubdivisionsPage(): bool
    {
        $user = auth()->user();

        return (bool) ($user && $user->hasAnyRole([
            'Super-Admin',
            'Администратор',
            'Руководитель отдела',
            'Руководитель компании',
        ]));
    }

    /**
     * ID пользователей в подразделении учётной записи и ниже по иерархии (не соседние ветки).
     * null — без ограничения (админ или руководитель компании).
     */
    protected function getSubdivisionSubtreeUserIds(): ?array
    {
        if ($this->isAdmin() || $this->hasGlobalTaskAndAnalyticsScope()) {
            return null;
        }

        $user = auth()->user();
        if (! $user) {
            return [];
        }

        $subdivision = $user->subdivision;
        if (! $subdivision) {
            return [$user->id];
        }

        return $subdivision->allUsers()->pluck('id')->unique()->values()->all();
    }

    /**
     * Пользователи, с которыми есть общая доска задач (department_user).
     */
    protected function getCoBoardUserIds(): array
    {
        $user = auth()->user();
        if (! $user) {
            return [];
        }

        $deptIds = $user->departments()->pluck('departments.id')->all();
        if ($deptIds === []) {
            return [$user->id];
        }

        $ids = DB::table('department_user')
            ->whereIn('department_id', $deptIds)
            ->pluck('user_id')
            ->unique()
            ->values()
            ->all();

        $ids[] = $user->id;

        return array_values(array_unique($ids));
    }

    /**
     * ID досок: свои доски + предки для связности дерева. null — все доски.
     */
    protected function getAllowedBoardDepartmentIds(): ?array
    {
        if ($this->isAdmin() || $this->hasGlobalTaskAndAnalyticsScope()) {
            return null;
        }

        $user = auth()->user();
        if (! $user) {
            return [];
        }

        $memberDeptIds = $user->departments()->pluck('departments.id')->all();
        if ($memberDeptIds === []) {
            return [];
        }

        return $this->expandDepartmentAncestorsForBoards($memberDeptIds);
    }

    /**
     * @param  array<int>  $deptIds
     * @return array<int>
     */
    protected function expandDepartmentAncestorsForBoards(array $deptIds): array
    {
        $all = collect($deptIds);
        foreach ($deptIds as $id) {
            $dept = Department::find($id);
            $seen = [];
            while ($dept && $dept->parent_id) {
                if (isset($seen[$dept->id])) {
                    break;
                }
                $seen[$dept->id] = true;
                $all->push($dept->parent_id);
                $dept = $dept->parent;
            }
        }

        return $all->unique()->values()->all();
    }

    /**
     * Ветка (узел + потомки) пересекает множество разрешённых досок.
     *
     * @param  array<int>  $allowedIds
     */
    protected function departmentBranchIntersectsAllowed(Department $node, array $allowedIds): bool
    {
        $visited = [];

        return $this->departmentBranchIntersectsAllowedRecursive($node, $allowedIds, $visited);
    }

    /**
     * @param  array<int, true>  $visited
     */
    private function departmentBranchIntersectsAllowedRecursive(Department $node, array $allowedIds, array &$visited): bool
    {
        if (isset($visited[$node->id])) {
            return false;
        }
        $visited[$node->id] = true;

        if (in_array($node->id, $allowedIds, true)) {
            return true;
        }

        foreach ($node->children as $child) {
            if ($this->departmentBranchIntersectsAllowedRecursive($child, $allowedIds, $visited)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @deprecated Используйте getSubdivisionSubtreeUserIds / getCoBoardUserIds по контексту.
     * Оставлено для обратной совместимости: = поддерево подразделения.
     */
    protected function getVisibleUserIds(): ?array
    {
        return $this->getSubdivisionSubtreeUserIds();
    }

    /**
     * Подразделения, видимые пользователю.
     */
    protected function getVisibleSubdivisions(): Collection
    {
        if ($this->isAdmin() || $this->hasGlobalTaskAndAnalyticsScope()) {
            return Subdivision::ordered()->get();
        }

        $user = auth()->user();
        $subdivision = $user?->subdivision;

        if (! $subdivision) {
            return collect();
        }

        return $this->flattenSubdivisionTree($subdivision);
    }

    /**
     * Flatten a subdivision node + all descendants into a single collection.
     */
    private function flattenSubdivisionTree(Subdivision $node): Collection
    {
        $node->loadMissing('children');
        $result = collect([$node]);
        foreach ($node->children as $child) {
            $result = $result->merge($this->flattenSubdivisionTree($child));
        }

        return $result;
    }

    /**
     * Apply visible user filter to a query builder (поддерево подразделения; глобальный охват — без фильтра).
     */
    protected function applyVisibleUsersFilter($query, string $column = 'user_id')
    {
        $visibleIds = $this->getSubdivisionSubtreeUserIds();
        if ($visibleIds !== null) {
            $query->whereIn($column, $visibleIds);
        }

        return $query;
    }

    /**
     * User is member of at least one department (board) attached to the task. Admins and руководитель компании pass.
     */
    protected function userHasAccessToTaskBoards(Task $task, ?User $user = null): bool
    {
        $user = $user ?? auth()->user();
        if (! $user) {
            return false;
        }
        if ($user->hasRole('Super-Admin') || $user->hasRole('Администратор') || $user->hasRole('Руководитель компании')) {
            return true;
        }
        $userDeptIds = $user->departments()->pluck('departments.id')->all();
        if ($userDeptIds === []) {
            return false;
        }

        return $task->departments()->whereIn('departments.id', $userDeptIds)->exists();
    }

    /**
     * Full task visibility: руководитель компании — все; иначе доска + участники с общих досок (или сам участник).
     */
    protected function userCanViewTask(Task $task, ?User $user = null): bool
    {
        $user = $user ?? auth()->user();
        if (! $user) {
            return false;
        }
        if ($user->hasRole('Super-Admin') || $user->hasRole('Администратор') || $user->hasRole('Руководитель компании')) {
            return true;
        }
        if (! $this->userHasAccessToTaskBoards($task, $user)) {
            return false;
        }

        $coBoardIds = $this->getCoBoardUserIds();
        $task->loadMissing(['responsibles', 'observers']);
        $taskUserIds = collect([$task->user_id, $task->responsible_id])
            ->merge($task->responsibles->pluck('id'))
            ->merge($task->observers->pluck('id'))
            ->filter()
            ->unique()
            ->values()
            ->all();

        if (in_array($user->id, $taskUserIds, true)) {
            return true;
        }

        return count(array_intersect($taskUserIds, $coBoardIds)) > 0;
    }
}
