<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\EditorUploadService;

class EditorImageUploadController extends Controller
{
    /**
     * Handle TinyMCE image uploads (paste or insert) and return a public URL.
     */
    public function store(Request $request, EditorUploadService $service)
    {
        $request->validate([
            'file' => ['required', 'image', 'max:204800'], // 200MB in KB
        ]);

        $url = $service->uploadAndResize($request->file('file'));

        return response()->json([
            'location' => $url,
        ], 201);
    }
}
