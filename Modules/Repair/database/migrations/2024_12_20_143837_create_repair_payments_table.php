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
        Schema::create('repair_payments', function (Blueprint $table) {
            $table->id();

             $table->foreignId('repair_id')->constrained();

            $table->date('date');
            $table->boolean('for_diagnostics');
            $table->float('amount');
            $table->float('amount_uzs');

            $table->foreignId('currency_id')->constrained();
            $table->foreignId('cashbox_id')->constrained();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('repair_payments');
    }
};
