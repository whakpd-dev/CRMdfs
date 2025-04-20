<?php

use App\Models\Department;
use App\Models\Task;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('task_department', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(Task::class, 'task_id')->nullable();
            $table->foreignIdFor(Department::class, 'department_id')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('task_department');
    }
};
