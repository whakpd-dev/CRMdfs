<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Make 'cycle' column nullable on schedules table (MySQL/MariaDB)
        DB::statement('ALTER TABLE schedules MODIFY cycle INT NULL');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revert 'cycle' column to NOT NULL
        DB::statement('ALTER TABLE schedules MODIFY cycle INT NOT NULL');
    }
};
