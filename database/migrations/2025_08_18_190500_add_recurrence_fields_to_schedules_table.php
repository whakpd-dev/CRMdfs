<?php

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
        Schema::table('schedules', function (Blueprint $table) {
            // Add mode enum with default to maintain BC
            $table->enum('mode', ['every_n_days', 'on_specific_dates', 'on_month_days'])
                  ->default('every_n_days')
                  ->after('cycle');

            // For on_month_days
            $table->json('month_days')->nullable()->after('mode');
            $table->char('time', 5)->nullable()->after('month_days'); // HH:MM

            // Per-schedule timezone override
            $table->string('timezone')->nullable()->after('time');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('schedules', function (Blueprint $table) {
            $table->dropColumn(['mode', 'month_days', 'time', 'timezone']);
        });
    }
};
