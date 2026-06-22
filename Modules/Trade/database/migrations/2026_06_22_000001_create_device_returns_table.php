<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Возврат (qaytarib olish) hujjati — mijozga bog'lanmagan.
     * Kim qaytarib keldi (returner_name), sana va qaytarilgan qurilmalar
     * (device_return_devices). Qaytarilgan pul alohida device_return_payments
     * jadvalida (order_payments kabi) — bir hujjatda bir nechta to'lov bo'lishi mumkin.
     */
    public function up(): void
    {
        Schema::create('device_returns', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->string('returner_name');
            $table->boolean('is_resellable')->default(true);
            $table->text('note')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_returns');
    }
};
