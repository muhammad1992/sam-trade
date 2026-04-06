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
        Schema::table('order_item_devices', function (Blueprint $table) {
            $table->dropForeign(['order_item_id']);
            $table->dropForeign(['device_id']);
            $table->foreign('order_item_id')->references('id')->on('order_items')->restrictOnDelete();
            $table->foreign('device_id')->references('id')->on('devices')->restrictOnDelete();
        });

        Schema::table('receipt_devices', function (Blueprint $table) {
            $table->dropForeign(['receipt_id']);
            $table->dropForeign(['device_id']);
            $table->foreign('receipt_id')->references('id')->on('receipts')->restrictOnDelete();
            $table->foreign('device_id')->references('id')->on('devices')->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('order_item_devices', function (Blueprint $table) {
            $table->dropForeign(['order_item_id']);
            $table->dropForeign(['device_id']);
            $table->foreign('order_item_id')->references('id')->on('order_items')->cascadeOnDelete();
            $table->foreign('device_id')->references('id')->on('devices')->cascadeOnDelete();
        });

        Schema::table('receipt_devices', function (Blueprint $table) {
            $table->dropForeign(['receipt_id']);
            $table->dropForeign(['device_id']);
            $table->foreign('receipt_id')->references('id')->on('receipts')->cascadeOnDelete();
            $table->foreign('device_id')->references('id')->on('devices')->cascadeOnDelete();
        });
    }
};
