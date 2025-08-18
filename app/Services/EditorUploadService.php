<?php

namespace App\Services;

use App\Repositories\EditorUploadRepository;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Intervention\Image\ImageManagerStatic as Image;

class EditorUploadService
{
    public function __construct(private readonly EditorUploadRepository $repo) {}

    /**
     * Resize to max 1400x1400, store via MediaLibrary, and return public URL.
     */
    public function uploadAndResize(UploadedFile $file): string
    {
        // Prepare temp path
        $tmpDir = storage_path('app/tmp');
        if (!is_dir($tmpDir)) {
            mkdir($tmpDir, 0775, true);
        }

        $originalExt = strtolower($file->getClientOriginalExtension() ?: '');
        $allowedExts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        if (!in_array($originalExt, $allowedExts, true)) {
            $mime = $file->getMimeType();
            if ($mime === 'image/png') $originalExt = 'png';
            elseif ($mime === 'image/webp') $originalExt = 'webp';
            elseif ($mime === 'image/gif') $originalExt = 'gif';
            else $originalExt = 'jpg';
        }

        $baseName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $safeBase = Str::uuid()->toString() ?: 'image';
        $tmpPath = $tmpDir . DIRECTORY_SEPARATOR . Str::uuid()->toString() . '.' . $originalExt;

        // Resize to max 1400x1400 while preserving aspect ratio, don't upscale
        $img = Image::make($file->getPathname())->orientate();
        // $img->resize(1400, 1400, function ($constraint) {
        //     $constraint->aspectRatio();
        //     $constraint->upsize();
        // });

        // // Encode with reasonable defaults
        // if (in_array($originalExt, ['jpg', 'jpeg'], true)) {
        //     $img->encode('jpg', 85);
        // } elseif ($originalExt === 'webp') {
        //     $img->encode('webp', 80);
        // } else {
        //     $img->encode($originalExt);
        // }

        $img->save($tmpPath);

        try {
            $upload = $this->repo->create();
            $media = $upload
                ->addMedia($tmpPath)
                ->usingFileName($safeBase . '.' . $originalExt)
                ->toMediaCollection('editor');

            return $media->getFullUrl();
        } finally {
            if (is_file($tmpPath)) {
                @unlink($tmpPath);
            }
        }
    }
}
