<?php

namespace App\Http\Controllers;

use App\Models\Subdivision;
use App\Models\User;
use App\Services\SubdivisionService;
use App\Traits\SubdivisionAccess;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SubdivisionController extends Controller
{
    use SubdivisionAccess;

    protected SubdivisionService $subdivisionService;

    public function __construct(SubdivisionService $subdivisionService)
    {
        $this->subdivisionService = $subdivisionService;
    }

    public function index(Request $request)
    {
        if (! $this->canAccessSubdivisionsPage()) {
            abort(403);
        }

        if ($this->isAdmin() || auth()->user()->hasRole('Руководитель компании')) {
            $treeData = $this->subdivisionService->buildTreeantData();
        } else {
            $treeData = $this->buildRestrictedTreeData();
        }

        $listQuery = Subdivision::withCount('users')
            ->with(['children' => function ($q) {
                $q->withCount('users')
                    ->with(['children' => function ($q2) {
                        $q2->withCount('users')
                            ->with(['children' => function ($q3) {
                                $q3->withCount('users')->orderBy('name');
                            }])
                            ->orderBy('name');
                    }])
                    ->orderBy('name');
            }])
            ->whereNull('parent_id')
            ->orderBy('name');

        if ($this->isAdmin() || auth()->user()->hasRole('Руководитель компании')) {
            $listData = $listQuery->get();
        } else {
            $visibleIds = $this->getVisibleSubdivisions()->pluck('id')->all();
            $listData = $listQuery->get()
                ->map(fn (Subdivision $root) => $this->pruneSubdivisionTree($root, $visibleIds))
                ->filter();
        }

        $view = $request->input('view', 'list');

        return view('subdivisions.index', compact('treeData', 'listData', 'view'));
    }

    /**
     * Recursively prune branches that don't lead to any visible subdivision.
     * Returns the node with filtered children, or null if neither this node
     * nor any descendant is in $visibleIds.
     *
     * @param  array<int>  $visibleIds
     */
    private function pruneSubdivisionTree(Subdivision $node, array $visibleIds): ?Subdivision
    {
        $prunedChildren = $node->children
            ->map(fn (Subdivision $child) => $this->pruneSubdivisionTree($child, $visibleIds))
            ->filter()
            ->values();

        $nodeIsVisible = in_array($node->id, $visibleIds, true);

        if (! $nodeIsVisible && $prunedChildren->isEmpty()) {
            return null;
        }

        $node->setRelation('children', $prunedChildren);
        $node->setAttribute('users_count', $nodeIsVisible ? ($node->users_count ?? 0) : 0);

        return $node;
    }

    /**
     * Store a newly created subdivision.
     */
    public function store(Request $request): JsonResponse
    {
        if (! $this->isAdmin()) {
            return response()->json(['success' => false, 'message' => 'Нет доступа'], 403);
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'parent_id' => 'nullable|exists:subdivisions,id',
        ]);

        try {
            $subdivision = $this->subdivisionService->createSubdivision($request->only(['name', 'parent_id']));

            return response()->json([
                'success' => true,
                'message' => 'Подразделение успешно создано',
                'subdivision' => $subdivision,
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Display the specified subdivision details.
     */
    public function show(int $id): JsonResponse
    {
        if (! $this->canAccessSubdivisionsPage()) {
            return response()->json(['success' => false, 'message' => 'Нет доступа'], 403);
        }

        try {
            if (! $this->isAdmin()) {
                $visibleSubs = $this->getVisibleSubdivisions()->pluck('id')->toArray();
                if (! in_array($id, $visibleSubs)) {
                    return response()->json(['success' => false, 'message' => 'Нет доступа'], 403);
                }
            }

            $details = $this->subdivisionService->getSubdivisionDetails($id);

            return response()->json([
                'success' => true,
                'data' => $details,
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 404);
        }
    }

    /**
     * Update the specified subdivision.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        if (! $this->isAdmin()) {
            return response()->json(['success' => false, 'message' => 'Нет доступа'], 403);
        }

        $request->validate([
            'name' => 'required|string|max:255',
        ]);

        try {
            $updated = $this->subdivisionService->updateSubdivision($id, $request->only(['name']));

            if ($updated) {
                return response()->json([
                    'success' => true,
                    'message' => 'Подразделение успешно обновлено',
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Не удалось обновить подразделение',
            ], 400);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Remove the specified subdivision.
     */
    public function destroy(int $id): JsonResponse
    {
        if (! $this->isAdmin()) {
            return response()->json(['success' => false, 'message' => 'Нет доступа'], 403);
        }

        try {
            $deleted = $this->subdivisionService->deleteSubdivision($id);

            if ($deleted) {
                return response()->json([
                    'success' => true,
                    'message' => 'Подразделение успешно удалено',
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Не удалось удалить подразделение',
            ], 400);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Get tree data for AJAX requests.
     */
    public function getTreeData(): JsonResponse
    {
        if (! $this->canAccessSubdivisionsPage()) {
            return response()->json(['success' => false, 'message' => 'Нет доступа'], 403);
        }

        try {
            if ($this->isAdmin() || auth()->user()->hasRole('Руководитель компании')) {
                $treeData = $this->subdivisionService->buildTreeantData();
            } else {
                $treeData = $this->buildRestrictedTreeData();
            }

            return response()->json([
                'success' => true,
                'data' => $treeData,
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get subdivisions for dropdown.
     */
    public function getForDropdown(): JsonResponse
    {
        if (! $this->canAccessSubdivisionsPage()) {
            return response()->json(['success' => false, 'message' => 'Нет доступа'], 403);
        }

        try {
            if ($this->isAdmin() || auth()->user()->hasRole('Руководитель компании')) {
                $subdivisions = $this->subdivisionService->getForDropdown();
            } else {
                $visible = $this->getVisibleSubdivisions();
                $subdivisions = $visible->map(fn ($s) => [
                    'id' => $s->id,
                    'text' => str_repeat('— ', max(0, $s->level - 1)).$s->name,
                ])->values()->toArray();
            }

            return response()->json([
                'success' => true,
                'data' => $subdivisions,
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Move subdivision to a new parent.
     */
    public function move(Request $request, int $id): JsonResponse
    {
        if (! $this->isAdmin()) {
            return response()->json(['success' => false, 'message' => 'Нет доступа'], 403);
        }

        $request->validate([
            'new_parent_id' => 'nullable|exists:subdivisions,id',
        ]);

        try {
            $newParentId = $request->input('new_parent_id');

            $moved = $this->subdivisionService->moveSubdivision($id, $newParentId);

            if ($moved) {
                return response()->json([
                    'success' => true,
                    'message' => 'Подразделение успешно перемещено',
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Не удалось переместить подразделение',
            ], 400);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Дерево от подразделения пользователя вниз (без соседних веток верхнего уровня).
     */
    private function buildRestrictedTreeData(): array
    {
        $user = auth()->user();
        $subdivision = $user->subdivision;

        if (! $subdivision) {
            return [
                'chart' => [
                    'container' => '#subdivision-tree',
                    'rootOrientation' => 'NORTH',
                    'nodeAlign' => 'CENTER',
                    'connectors' => ['type' => 'step'],
                    'node' => ['HTMLclass' => 'subdivision-node'],
                ],
                'nodeStructure' => [
                    'text' => ['name' => 'Нет подразделения'],
                    'HTMLclass' => 'subdivision-node',
                    'children' => [],
                ],
            ];
        }

        $subdivision->loadMissing('children');

        return [
            'chart' => [
                'container' => '#subdivision-tree',
                'rootOrientation' => 'NORTH',
                'nodeAlign' => 'CENTER',
                'connectors' => ['type' => 'step'],
                'node' => ['HTMLclass' => 'subdivision-node', 'collapsable' => true],
            ],
            'nodeStructure' => $this->buildNodeStructure($subdivision),
        ];
    }

    private function buildNodeStructure(Subdivision $sub): array
    {
        $node = [
            'text' => ['name' => $sub->name],
            'HTMLclass' => 'subdivision-node level-'.$sub->level,
            'HTMLid' => 'subdivision-'.$sub->id,
        ];

        $colorClass = 'subdivision-color-'.str_replace('#', '', strtolower($sub->effective_color));
        $node['HTMLclass'] .= ' colored-node '.$colorClass;

        if ($sub->children->isNotEmpty()) {
            $node['children'] = [];
            foreach ($sub->children as $child) {
                $node['children'][] = $this->buildNodeStructure($child);
            }
            if ($sub->level >= 3) {
                $node['collapsed'] = true;
            }
        }

        return $node;
    }

    /**
     * Assign a user as head of subdivision.
     */
    public function assignHead(Request $request, int $id): JsonResponse
    {
        if (! $this->isAdmin()) {
            return response()->json(['success' => false, 'message' => 'Нет доступа'], 403);
        }

        $request->validate([
            'user_id' => 'required|integer|exists:users,id',
        ]);

        $subdivision = Subdivision::findOrFail($id);
        $user = User::findOrFail($request->user_id);

        $previousHead = User::where('subdivision_id', $id)
            ->whereHas('roles', fn ($q) => $q->where('name', 'Руководитель отдела'))
            ->first();

        if ($previousHead && $previousHead->id !== $user->id) {
            $previousHead->removeRole('Руководитель отдела');
            if (! $previousHead->hasAnyRole(['Super-Admin', 'Администратор', 'Руководитель компании'])) {
                $previousHead->assignRole('Сотрудник');
            }
        }

        if (! $user->hasRole('Руководитель отдела')) {
            $user->assignRole('Руководитель отдела');
        }
        if ($user->subdivision_id !== $id) {
            $user->update(['subdivision_id' => $id]);
        }

        return response()->json([
            'success' => true,
            'message' => "{$user->name} {$user->surname} назначен(а) руководителем",
        ]);
    }

    /**
     * Fire (soft-delete) a user from subdivision detail card.
     */
    public function fireUser(Request $request, int $subdivisionId): JsonResponse
    {
        if (! $this->isAdmin()) {
            return response()->json(['success' => false, 'message' => 'Нет доступа'], 403);
        }

        $request->validate([
            'user_id' => 'required|integer|exists:users,id',
        ]);

        $user = User::findOrFail($request->user_id);

        if ($user->hasRole('Super-Admin')) {
            return response()->json(['success' => false, 'message' => 'Нельзя уволить Super-Admin'], 403);
        }

        $user->delete();

        return response()->json([
            'success' => true,
            'message' => "{$user->name} {$user->surname} уволен(а)",
        ]);
    }

    /**
     * Export org structure as a printable HTML page (for PDF via browser print).
     */
    public function exportPdf()
    {
        if (! $this->canAccessSubdivisionsPage()) {
            abort(403);
        }

        $currentUser = auth()->user();
        $isAdmin = $currentUser->hasRole('Super-Admin') || $currentUser->hasRole('Администратор');
        $isCompanyHead = $currentUser->hasRole('Руководитель компании');

        if ($isAdmin || $isCompanyHead) {
            $rootNodes = Subdivision::root()->ordered()->with('descendants.users')->get();
        } else {
            $subdivision = $currentUser->subdivision;
            $rootNodes = $subdivision ? collect([$subdivision]) : collect();
        }

        return view('subdivisions.export-pdf', compact('rootNodes'));
    }
}
