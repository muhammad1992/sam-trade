<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('outflow_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outflow_id')->constrained('outflow')->cascadeOnDelete();
            $table->foreignId('device_id')->constrained('devices')->restrictOnDelete();
            $table->boolean('affects_stock')->default(true);
            $table->timestamps();
            $table->unique(['outflow_id', 'device_id']);
            $table->index('device_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('outflow_devices');
    }
};
