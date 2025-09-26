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
        Schema::create('order_changes', function (Blueprint $table) {
            $table->id();

            $table->foreignId('order_id')->constrained();

            $table->date('date');
            $table->double('amount');
            $table->double('amount_uzs')->nullable();

            $table->foreignId('currency_id')->constrained();
            $table->foreignId('cashbox_id')->constrained();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_changes');
    }
};
