<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Возврат bo'yicha qaytarilgan pul (order_payments kabi).
     * Bir hujjatda bir nechta to'lov bo'lishi mumkin (har xil kassa/valyuta).
     * Bu pul kassadan chiqadi (расход) — CalculateCashboxBalanceFromDate uni
     * order_change kabi kassa qoldig'idan ayiradi.
     */
    public function up(): void
    {
        Schema::create('device_return_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_return_id')->constrained('device_returns')->cascadeOnDelete();
            $table->date('date');
            $table->decimal('amount', 20, 2);
            $table->foreignId('currency_id')->constrained('currencies');
            $table->foreignId('cashbox_id')->constrained('cashboxes');
            $table->text('note')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_return_payments');
    }
};
