<?php

namespace App\Http\Controllers;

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
        $canCreateLevel2 = $this->subdivisionService->canCreateLevel2Subdivision();
        
        return view('subdivisions.index', compact('treeData', 'canCreateLevel2'));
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
}
