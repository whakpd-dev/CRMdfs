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
        Schema::create('schedule_dates', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(Schedule::class, 'schedule_id')->constrained('schedules')->onDelete('cascade');
            // run_at stored in UTC
            $table->dateTime('run_at');
            $table->boolean('selected')->default(true);
            $table->timestamps();

            $table->unique(['schedule_id', 'run_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('schedule_dates');
    }
};
