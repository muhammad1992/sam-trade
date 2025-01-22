<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Modules\Cash\Models\Currency;
use Modules\Repair\Models\Cashbox;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('incomes', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->foreignIdFor(Cashbox::class);
            $table->decimal('amount', 14, 2);
            $table->foreignIdFor(Currency::class);
            $table->text('note')->nullable();
            $table->timestamps();
            $table->softDeletes();

            //fk
            $table->foreign('cashbox_id')->references('id')->on('cashboxes');
            $table->foreign('currency_id')->references('id')->on('currencies');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('incomes');
    }
};
