<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subtasks', function (Blueprint $table) {
            $table->unsignedInteger('sort_order')->default(0)->after('task_id');
        });

        DB::table('subtasks')
            ->orderBy('task_id')
            ->orderBy('id')
            ->select(['id', 'task_id'])
            ->chunkById(500, function ($subtasks) {
                $positions = [];
                foreach ($subtasks as $subtask) {
                    $positions[$subtask->task_id] = ($positions[$subtask->task_id] ?? 0) + 1;
                    DB::table('subtasks')
                        ->where('id', $subtask->id)
                        ->update(['sort_order' => $positions[$subtask->task_id]]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('subtasks', function (Blueprint $table) {
            $table->dropColumn('sort_order');
        });
    }
};
