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
        Schema::create('currency_inner_rates', function (Blueprint $table) {
            $table->id();

            //currency_id
            $table->foreignId('currency_id')->constrained('currencies');
            //date
            $table->date('date');
            //rate
            $table->decimal('rate', 10, 2)->comment('1 currency_id qancha sum buladi');

            $table->unique(['currency_id', 'date']);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('currency_rates');
    }
};
