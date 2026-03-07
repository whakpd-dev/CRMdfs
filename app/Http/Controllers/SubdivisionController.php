<?php

namespace App\Http\Controllers;

use App\Models\Subdivision;
use App\Services\SubdivisionService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Exception;

class SubdivisionController extends Controller
{
    protected SubdivisionService $subdivisionService;

    public function __construct(SubdivisionService $subdivisionService)
    {
        $this->subdivisionService = $subdivisionService;
    }

    /**
     * Display the subdivisions index page.
     */
    public function index()
    {
        $treeData = $this->subdivisionService->buildTreeantData();
        
        return view('subdivisions.index', compact('treeData'));
    }

    /**
     * Store a newly created subdivision.
     */
    public function store(Request $request): JsonResponse
    {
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
            $treeData = $this->subdivisionService->buildTreeantData();
            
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
            $subdivisions = $this->subdivisionService->getForDropdown();
            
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
