<?php

namespace App\Http\Controllers;

use App\Models\Subdivision;
use App\Services\SubdivisionService;
use App\Traits\SubdivisionAccess;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Exception;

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
        if ($this->isAdmin()) {
            $treeData = $this->subdivisionService->buildTreeantData();
        } else {
            $treeData = $this->buildRestrictedTreeData();
        }

        $listData = Subdivision::withCount('users')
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
            ->orderBy('name')
            ->get();

        $view = $request->input('view', 'list');

        return view('subdivisions.index', compact('treeData', 'listData', 'view'));
    }

    /**
     * Store a newly created subdivision.
     */
    public function store(Request $request): JsonResponse
    {
        if (!$this->isAdmin()) {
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
        try {
            if (!$this->isAdmin()) {
                $visibleSubs = $this->getVisibleSubdivisions()->pluck('id')->toArray();
                if (!in_array($id, $visibleSubs)) {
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
        if (!$this->isAdmin()) {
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
        if (!$this->isAdmin()) {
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
        try {
            if ($this->isAdmin()) {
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
        try {
            if ($this->isAdmin()) {
                $subdivisions = $this->subdivisionService->getForDropdown();
            } else {
                $visible = $this->getVisibleSubdivisions();
                $subdivisions = $visible->map(fn($s) => [
                    'id' => $s->id,
                    'text' => str_repeat('— ', max(0, $s->level - 1)) . $s->name,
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
        if (!$this->isAdmin()) {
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
     * Build tree data restricted to the current user's subdivision branch.
     */
    private function buildRestrictedTreeData(): array
    {
        $user = auth()->user();
        $subdivision = $user->subdivision;

        if (!$subdivision) {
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

        $rootNode = $subdivision->root_ancestor;
        $rootNode->load('descendants.users');

        return [
            'chart' => [
                'container' => '#subdivision-tree',
                'rootOrientation' => 'NORTH',
                'nodeAlign' => 'CENTER',
                'connectors' => ['type' => 'step'],
                'node' => ['HTMLclass' => 'subdivision-node', 'collapsable' => true],
            ],
            'nodeStructure' => $this->buildNodeStructure($rootNode),
        ];
    }

    private function buildNodeStructure(Subdivision $sub): array
    {
        $node = [
            'text' => ['name' => $sub->name],
            'HTMLclass' => 'subdivision-node level-' . $sub->level,
            'HTMLid' => 'subdivision-' . $sub->id,
        ];

        $colorClass = 'subdivision-color-' . str_replace('#', '', strtolower($sub->effective_color));
        $node['HTMLclass'] .= ' colored-node ' . $colorClass;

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
     * Export org structure as a printable HTML page (for PDF via browser print).
     */
    public function exportPdf()
    {
        $currentUser = auth()->user();
        $isAdmin = $currentUser->hasRole('Super-Admin') || $currentUser->hasRole('Администратор');

        if ($isAdmin) {
            $rootNodes = Subdivision::root()->ordered()->with('descendants.users')->get();
        } else {
            $subdivision = $currentUser->subdivision;
            if ($subdivision) {
                $rootNode = $subdivision->root_ancestor;
                $rootNode->load('descendants.users');
                $rootNodes = collect([$rootNode]);
            } else {
                $rootNodes = collect();
            }
        }

        return view('subdivisions.export-pdf', compact('rootNodes'));
    }
}
