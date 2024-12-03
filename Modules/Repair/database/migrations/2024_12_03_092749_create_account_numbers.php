<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('account_numbers', function (Blueprint $table) {
            $table->id();

            //company_id
            $table->foreignId('company_id')->constrained('companies');

            //account_number
            $table->string('account_number', 30);

            //bank_name
            $table->string('bank_name', 255);

            //mfo
            $table->string('mfo', 10);

            //oked
            $table->string('oked', 10);

            //phone
            $table->string('phone', 20);

            //director_tin
            $table->string('director_tin', 10);

            //director_name
            $table->string('director_name', 255);

            //status

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_numbers');
    }
};
