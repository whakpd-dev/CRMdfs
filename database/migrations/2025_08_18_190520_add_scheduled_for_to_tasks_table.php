<?php

use App\Models\Schedule;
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
        Schema::table('tasks', function (Blueprint $table) {
            // Intended fire time of generated tasks, stored in UTC
            $table->dateTime('scheduled_for')->nullable()->after('schedule_id');

            // Enforce uniqueness of occurrences per schedule
            $table->unique(['schedule_id', 'scheduled_for']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropUnique(['schedule_id', 'scheduled_for']);
            $table->dropColumn('scheduled_for');
        });
    }
};
