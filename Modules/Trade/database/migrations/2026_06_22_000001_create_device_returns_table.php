<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Возврат (qaytarib olish) hujjati — mijozga bog'lanmagan.
     * Kim qaytarib keldi (returner_name), sana, qaytarilgan pul (kassadan расход)
     * va qaytarilgan qurilmalar (device_return_devices pivot orqali).
     */
    public function up(): void
    {
        Schema::create('device_returns', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->string('returner_name');
            $table->decimal('amount', 20, 2)->default(0);
            $table->foreignId('currency_id')->constrained('currencies');
            $table->foreignId('cashbox_id')->constrained('cashboxes');
            $table->boolean('is_resellable')->default(true);
            $table->foreignId('expense_id')->nullable()->constrained('expenses')->nullOnDelete();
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
