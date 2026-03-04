<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('user_external_mappings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('external_system')->default('1c');
            $table->string('external_id');
            $table->timestamps();
            $table->unique(['external_system', 'external_id']);
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('user_external_mappings');
    }
};
