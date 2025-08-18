<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class EditorUpload extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia;

    protected $table = 'editor_uploads';

    protected $guarded = [];

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('editor')
            ->useDisk('editor')
            ->singleFile();
    }
}
