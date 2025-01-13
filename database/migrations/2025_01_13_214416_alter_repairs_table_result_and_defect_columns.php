<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::dropColumns('repairs', ['result', 'defect']);

        Schema::table('repairs', function (Blueprint $table) {
            $table->json('result')->nullable();
            $table->json('defect')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropColumns('repairs', ['result', 'defect']);

        Schema::table('repairs', function (Blueprint $table) {
            $table->text('result')->nullable();
            $table->text('defect')->nullable();
        });
    }
};
