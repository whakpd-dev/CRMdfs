<?php

use App\Models\Schedule;
use App\Models\User;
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
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->foreignIdFor(User::class, 'user_id')->nullable();
            $table->foreignIdFor(User::class, 'responsible_id')->nullable();
            $table->foreignIdFor(User::class, 'executor_id')->nullable();
            $table->text('description')->nullable();
            $table->date('completion_date')->nullable();
            $table->integer('estimated_time')->nullable();
            $table->string('status')->default('created');
            $table->string('priority')->default('low');
            $table->string('result')->nullable();
            $table->boolean('needs_review')->default(false);
            $table->boolean('is_reviewed')->default(false);
            $table->foreignIdFor(User::class, 'reviewer_id')->nullable();
            $table->date('review_date')->nullable();
            $table->foreignIdFor(Schedule::class, 'schedule_id')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};
