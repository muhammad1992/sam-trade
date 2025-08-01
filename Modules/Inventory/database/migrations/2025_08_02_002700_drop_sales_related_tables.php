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
        // Drop sale_payments table first because it has a foreign key to sales
        Schema::dropIfExists('sale_payments');

        // Then drop sales table
        Schema::dropIfExists('sales');
    }

    /**
     * Reverse the migrations.
     *
     * Note: This migration is for removing sales functionality,
     * so the down method is intentionally empty as we don't want to recreate these tables.
     */
    public function down(): void
    {
        // No down migration as we're permanently removing these tables
    }
};
