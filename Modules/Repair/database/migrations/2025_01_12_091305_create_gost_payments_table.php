<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('gost_payments', function (Blueprint $table) {
            $table->id();

            //device_type_id unique
            $table->unsignedBigInteger('device_type_id')->unique();
            //fk
            $table->foreign('device_type_id')->references('id')->on('device_types');

            //amount
            $table->integer('amount');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('gost_payments');
    }
};
