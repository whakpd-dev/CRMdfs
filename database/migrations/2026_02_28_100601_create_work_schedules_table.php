<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('work_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->onDelete('set null');
            $table->string('external_employee_id')->nullable();
            $table->date('date');
            $table->time('shift_start')->nullable();
            $table->time('shift_end')->nullable();
            $table->string('shift_type')->nullable();
            $table->string('source')->default('1c');
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'date']);
            $table->index(['date', 'user_id']);
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('work_schedules');
    }
};
