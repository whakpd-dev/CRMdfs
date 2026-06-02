<?php

namespace App\Services;

use App\Models\Subdivision;
use App\Models\User;
use App\Traits\SubdivisionBranch;
use Illuminate\Support\Collection;

class BirthdayVisibilityService
{
    use SubdivisionBranch;

    public function __construct(
        private readonly NotificationService $notificationService
    ) {}

    /**
     * Top-level org branches (direct children of the root node).
     */
    public function getTopLevelBranches(): Collection
    {
        return Subdivision::query()
            ->whereHas('parent', fn ($q) => $q->whereNull('parent_id'))
            ->orderBy('order')
            ->orderBy('name')
            ->get();
    }

    public function canConfigureBirthdayBranches(User $user): bool
    {
        return $user->hasRole('Руководитель отдела')
            || $user->hasRole('Руководитель компании')
            || $user->hasRole('Администратор')
            || $user->hasRole('Super-Admin');
    }

    /**
     * Tree of selectable subdivisions: root node(s) with nested children.
     *
     * @return Collection<int, array{subdivision: Subdivision, children: array<int, array>}>
     */
    public function getBranchSelectionTree(): Collection
    {
        $grouped = Subdivision::query()
            ->orderBy('order')
            ->orderBy('name')
            ->get()
            ->groupBy(fn (Subdivision $node) => $node->parent_id ?? 0);

        $roots = $grouped->get(0, collect());

        return $roots->map(fn (Subdivision $root) => [
            'subdivision' => $root,
            'children' => $this->buildSelectionChildren($root->id, $grouped),
        ]);
    }

    /**
     * All subdivision IDs that may be saved in user_birthday_branches.
     *
     * @return array<int>
     */
    public function getSelectableSubdivisionIds(): array
    {
        $ids = [];

        foreach ($this->getBranchSelectionTree() as $group) {
            $ids[] = $group['subdivision']->id;
            $ids = array_merge($ids, $this->flattenTreeIds($group['children']));
        }

        return array_values(array_unique($ids));
    }

    public function isNetworkSubdivision(Subdivision $subdivision): bool
    {
        return (bool) preg_match('/сеть/ui', $subdivision->name);
    }

    /**
     * User IDs whose birthdays/anniversaries the viewer should see.
     */
    public function getVisibleUserIds(User $viewer): array
    {
        if (! $this->canConfigureBirthdayBranches($viewer)) {
            return $this->userIdsInOwnBranch($viewer);
        }

        $viewer->loadMissing('birthdayBranches');

        $selectedBranchIds = $viewer->birthdayBranches->pluck('id')->all();

        if (! empty($selectedBranchIds)) {
            return $this->userIdsInBranches($selectedBranchIds);
        }

        return $this->userIdsInOwnBranch($viewer);
    }

    public function shouldNotifyAbout(User $recipient, User $birthdayPerson): bool
    {
        if (! $this->notificationService->userWantsNotification($recipient, 'birthday_notification')) {
            return false;
        }

        $visibleIds = $this->getVisibleUserIds($recipient);

        return in_array($birthdayPerson->id, $visibleIds, true);
    }

    /**
     * @param  array<int>  $branchIds
     * @return array<int>
     */
    public function userIdsInBranches(array $branchIds): array
    {
        if (empty($branchIds)) {
            return [];
        }

        return User::query()
            ->whereIn('subdivision_id', $branchIds)
            ->pluck('id')
            ->all();
    }

    /**
     * @return array<int>
     */
    private function userIdsInOwnBranch(User $viewer): array
    {
        $branchId = $this->getBranchId($viewer);
        if ($branchId === null) {
            return [$viewer->id];
        }

        $branch = Subdivision::with('descendants')->find($branchId);
        if (! $branch) {
            return [$viewer->id];
        }

        return $this->collectSubdivisionUserIds($branch);
    }

    /**
     * @param  \Illuminate\Support\Collection<int|string, \Illuminate\Support\Collection<int, Subdivision>>  $grouped
     * @return array<int, array{subdivision: Subdivision, children: array}>
     */
    private function buildSelectionChildren(int $parentId, Collection $grouped): array
    {
        return $grouped->get($parentId, collect())
            ->map(fn (Subdivision $node) => [
                'subdivision' => $node,
                'children' => $this->buildSelectionChildren($node->id, $grouped),
            ])
            ->values()
            ->all();
    }

    /**
     * @param  array<int, array{subdivision: Subdivision, children: array}>  $nodes
     * @return array<int>
     */
    private function flattenTreeIds(array $nodes): array
    {
        $ids = [];

        foreach ($nodes as $node) {
            $ids[] = $node['subdivision']->id;
            if (! empty($node['children'])) {
                $ids = array_merge($ids, $this->flattenTreeIds($node['children']));
            }
        }

        return $ids;
    }
}
