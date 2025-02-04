<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cashbox_balances', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->foreignId('cashbox_id')->constrained('cashboxes')->onDelete('cascade');
            $table->foreignId('currency_id')->constrained('currencies')->onDelete('cascade');
            $table->decimal('amount', 15, 2);
            $table->timestamps();

            // Create unique compound index
            $table->unique(['date', 'cashbox_id', 'currency_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cashbox_balances');
    }
}; 