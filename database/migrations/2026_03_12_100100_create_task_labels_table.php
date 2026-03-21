<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('task_labels', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('color', 7)->default('#6c757d');
            $table->timestamps();
        });

        Schema::create('task_task_label', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained()->onDelete('cascade');
            $table->foreignId('task_label_id')->constrained()->onDelete('cascade');
            $table->unique(['task_id', 'task_label_id']);
        });

        DB::table('task_labels')->insert([
            ['name' => 'Встреча', 'color' => '#007bff', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Звонок', 'color' => '#28a745', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Совещание', 'color' => '#6f42c1', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Дедлайн', 'color' => '#dc3545', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Документы', 'color' => '#fd7e14', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Обучение', 'color' => '#20c997', 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('task_task_label');
        Schema::dropIfExists('task_labels');
    }
};
