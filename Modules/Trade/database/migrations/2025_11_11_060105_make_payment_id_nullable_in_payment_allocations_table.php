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
        Schema::table('payment_allocations', function (Blueprint $table) {
            // Make payment_id nullable to support credit allocations from opening balance
            $table->unsignedBigInteger('payment_id')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Note: This will fail if there are any null payment_ids in the table
        Schema::table('payment_allocations', function (Blueprint $table) {
            $table->unsignedBigInteger('payment_id')->nullable(false)->change();
        });
    }
};
