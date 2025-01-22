<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Modules\Cash\Models\Currency;
use Modules\Repair\Models\Cashbox;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('currency_exchanges', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->decimal('amount', 14, 2);
            $table->foreignIdFor(Currency::class, 'from_currency_id');
            $table->foreignIdFor(Currency::class, 'to_currency_id');
            $table->foreignIdFor(Cashbox::class);
            $table->text('note')->nullable();
            $table->timestamps();
            $table->softDeletes();

            //fk
            $table->foreign('from_currency_id')->references('id')->on('currencies');
            $table->foreign('to_currency_id')->references('id')->on('currencies');
            $table->foreign('cashbox_id')->references('id')->on('cashboxes');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('currency_exchanges');
    }
};
