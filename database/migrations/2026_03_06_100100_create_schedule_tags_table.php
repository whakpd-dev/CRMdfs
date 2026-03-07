<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedule_tags', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('shift_type')->unique();
            $table->string('color', 7)->default('#28a745');
            $table->string('description')->nullable();
            $table->timestamps();
        });

        DB::table('schedule_tags')->insert([
            ['name' => 'Рабочий день', 'shift_type' => 'work', 'color' => '#28a745', 'description' => 'Обычный рабочий день', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Выходной', 'shift_type' => 'day_off', 'color' => '#6c757d', 'description' => 'Выходной день', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Отпуск', 'shift_type' => 'vacation', 'color' => '#17a2b8', 'description' => 'Ежегодный отпуск', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Больничный', 'shift_type' => 'sick_leave', 'color' => '#dc3545', 'description' => 'Больничный лист', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Командировка', 'shift_type' => 'business_trip', 'color' => '#007bff', 'description' => 'Служебная командировка', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Обучение', 'shift_type' => 'training', 'color' => '#fd7e14', 'description' => 'Обучение / повышение квалификации', 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('schedule_tags');
    }
};
