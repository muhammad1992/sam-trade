<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Migratsiyani bajaradi. */
    public function up(): void
    {
        Schema::create('module_replacement_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('module_replacement_id')->constrained('module_replacements')->cascadeOnDelete();
            $table->foreignId('device_id')->constrained('devices');
            $table->foreignId('from_model_id')->constrained('goods');
            $table->foreignId('to_model_id')->constrained('goods');
            $table->foreignId('device_package_id')->nullable()->constrained('device_packages');
            $table->timestamps();

            $table->unique(['module_replacement_id', 'device_id']);
        });
    }

    /** Migratsiyani bekor qiladi. */
    public function down(): void
    {
        Schema::dropIfExists('module_replacement_devices');
    }
};
