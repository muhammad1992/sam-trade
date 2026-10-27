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
        Schema::create('device_package_import_batches', function (Blueprint $table) {
            $table->id();
            $table->string('import_key', 64);
            $table->unsignedInteger('batch_number');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->json('result')->nullable();
            $table->timestamps();
            $table->unique(['import_key', 'batch_number'], 'device_package_import_batch_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('device_package_import_batches');
    }
};
