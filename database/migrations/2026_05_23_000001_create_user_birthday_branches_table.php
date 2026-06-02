<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_birthday_branches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subdivision_id')->constrained()->cascadeOnDelete();
            $table->unique(['user_id', 'subdivision_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_birthday_branches');
    }
};
