<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\FileUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class FileUploadController extends Controller
{
    protected FileUploadService $fileUploadService;

    public function __construct(FileUploadService $fileUploadService)
    {
        $this->fileUploadService = $fileUploadService;
    }

    /**
     * Upload a single file
     */
    public function upload(Request $request): JsonResponse
    {
        $request->validate([
            'file' => 'required|file',
        ]);

        try {
            $file = $request->file('file');
            $result = $this->fileUploadService->uploadPendingFile($file);

            if ($result['success']) {
                return response()->json($result, 200);
            }

            return response()->json($result, 500);
        } catch (\Exception $e) {
            Log::error('File upload error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => 'Ошибка загрузки файла',
            ], 500);
        }
    }

    /**
     * Delete/mark a file for deletion
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        try {
            $success = $this->fileUploadService->markFileForDeletion($id);

            if ($success) {
                return response()->json([
                    'success' => true,
                    'message' => 'Файл помечен для удаления',
                ], 200);
            }

            return response()->json([
                'success' => false,
                'error' => 'Файл не найден',
            ], 404);
        } catch (\Exception $e) {
            Log::error('File deletion error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => 'Ошибка удаления файла',
            ], 500);
        }
    }

    /**
     * Get file details
     */
    public function show(int $id): JsonResponse
    {
        try {
            $fileDetails = $this->fileUploadService->getPendingFileDetails($id);

            if ($fileDetails) {
                return response()->json([
                    'success' => true,
                    'file' => $fileDetails,
                ], 200);
            }

            return response()->json([
                'success' => false,
                'error' => 'Файл не найден',
            ], 404);
        } catch (\Exception $e) {
            Log::error('File details error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => 'Ошибка получения данных файла',
            ], 500);
        }
    }
}
