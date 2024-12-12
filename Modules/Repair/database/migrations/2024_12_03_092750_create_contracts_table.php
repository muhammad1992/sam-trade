<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('contracts', function (Blueprint $table) {
            $table->id();

            //number
            $table->string('number');

            //date
            $table->date('date');

            //contragent_id
            $table->foreignId('contragent_id')->constrained('contragents');

            //company_id
            $table->foreignId('account_number_id')->constrained('account_numbers');

            $table->timestamps();

            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contracts');
    }
};
