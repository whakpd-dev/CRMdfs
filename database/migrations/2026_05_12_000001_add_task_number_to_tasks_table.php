<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->unsignedBigInteger('task_number')->nullable()->after('id');
        });

        DB::table('tasks')
            ->whereNull('task_number')
            ->orderBy('id')
            ->select(['id'])
            ->chunkById(500, function ($tasks) {
                foreach ($tasks as $task) {
                    DB::table('tasks')
                        ->where('id', $task->id)
                        ->update(['task_number' => $task->id]);
                }
            });

        Schema::table('tasks', function (Blueprint $table) {
            $table->unique('task_number');
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropUnique(['task_number']);
            $table->dropColumn('task_number');
        });
    }
};
