<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE schedules MODIFY COLUMN mode ENUM('every_n_days','on_specific_dates','on_month_days','from_1c_schedule') DEFAULT 'every_n_days'");

        Schema::table('tasks', function (Blueprint $table) {
            $table->unsignedBigInteger('responsible_subdivision_id')->nullable()->after('responsible_position');
            $table->foreign('responsible_subdivision_id')->references('id')->on('subdivisions')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropForeign(['responsible_subdivision_id']);
            $table->dropColumn('responsible_subdivision_id');
        });

        DB::statement("ALTER TABLE schedules MODIFY COLUMN mode ENUM('every_n_days','on_specific_dates','on_month_days') DEFAULT 'every_n_days'");
    }
};
