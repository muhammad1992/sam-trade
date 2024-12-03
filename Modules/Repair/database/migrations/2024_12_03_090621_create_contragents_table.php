<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('contragents', function (Blueprint $table) {
            $table->id();

            //name
            $table->string('name');

            //phone
            $table->string('phone')->nullable();

            //address
            $table->string('address')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contragents');
    }
};
