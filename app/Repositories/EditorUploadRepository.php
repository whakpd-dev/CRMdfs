<?php

namespace App\Repositories;

use App\Models\EditorUpload;

class EditorUploadRepository
{
    public function create(array $attributes = []): EditorUpload
    {
        return EditorUpload::create($attributes);
    }
}
