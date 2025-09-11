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
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('subdivision_id')->nullable()->after('telegram_id');
            $table->foreign('subdivision_id')->references('id')->on('subdivisions')->onDelete('set null');
            $table->index('subdivision_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['subdivision_id']);
            $table->dropIndex(['subdivision_id']);
            $table->dropColumn('subdivision_id');
        });
    }
};
