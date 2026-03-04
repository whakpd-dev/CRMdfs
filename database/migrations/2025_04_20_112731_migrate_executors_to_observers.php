<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Move existing executors to observers table
        DB::statement("
            INSERT INTO task_observers (task_id, user_id, created_at, updated_at)
            SELECT id, executor_id, created_at, updated_at
            FROM tasks
            WHERE executor_id IS NOT NULL
            AND NOT EXISTS (
                SELECT 1 FROM task_observers 
                WHERE task_observers.task_id = tasks.id 
                AND task_observers.user_id = tasks.executor_id
            )
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Remove observers that match executor_id
        DB::statement("
            DELETE task_observers FROM task_observers
            INNER JOIN tasks ON task_observers.task_id = tasks.id
            WHERE task_observers.user_id = tasks.executor_id
        ");
    }
};
