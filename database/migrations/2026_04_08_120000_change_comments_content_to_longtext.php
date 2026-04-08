<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Rich-text comments (TinyMCE) may embed large base64 images; MySQL TEXT (~64 KB) is too small.
     */
    public function up(): void
    {
        if (! Schema::hasTable('comments')) {
            return;
        }

        DB::statement('ALTER TABLE `comments` MODIFY `content` LONGTEXT');
    }

    public function down(): void
    {
        if (! Schema::hasTable('comments')) {
            return;
        }

        // May fail if any row exceeds TEXT limit (~64 KB).
        DB::statement('ALTER TABLE `comments` MODIFY `content` TEXT');
    }
};
