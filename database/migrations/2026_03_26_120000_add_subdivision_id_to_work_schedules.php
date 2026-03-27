<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('work_schedules', function (Blueprint $table) {
            $table->unsignedBigInteger('subdivision_id')->nullable()->after('user_id');
            $table->foreign('subdivision_id')->references('id')->on('subdivisions')->nullOnDelete();
        });

        DB::statement('
            UPDATE work_schedules ws
            JOIN users u ON ws.user_id = u.id
            SET ws.subdivision_id = u.subdivision_id
            WHERE ws.subdivision_id IS NULL AND u.subdivision_id IS NOT NULL
        ');

        Schema::table('work_schedules', function (Blueprint $table) {
            $table->index('subdivision_id', 'ws_subdivision_id_index');
        });
    }

    public function down(): void
    {
        Schema::table('work_schedules', function (Blueprint $table) {
            $table->dropIndex('ws_subdivision_id_index');
            $table->dropForeign(['subdivision_id']);
            $table->dropColumn('subdivision_id');
        });
    }
};
