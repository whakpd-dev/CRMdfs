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
        Schema::table('subdivisions', function (Blueprint $table) {
            $table->string('external_1c_id', 36)->nullable()->unique()->after('name');
        });
    }

    public function down(): void
    {
        Schema::table('subdivisions', function (Blueprint $table) {
            $table->dropColumn('external_1c_id');
        });
    }
};
