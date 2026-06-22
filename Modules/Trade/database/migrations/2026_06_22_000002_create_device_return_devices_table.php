<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Возврат hujjatiga qaytarilgan qurilmalar (dona) bog'lanishi.
     */
    public function up(): void
    {
        Schema::create('device_return_devices', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('device_return_id');
            $table->unsignedBigInteger('device_id');
            $table->foreign('device_return_id')->references('id')->on('device_returns')->cascadeOnDelete();
            $table->foreign('device_id')->references('id')->on('devices')->cascadeOnDelete();
            $table->unique(['device_return_id', 'device_id']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_return_devices');
    }
};
