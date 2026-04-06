<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('device_packages', function (Blueprint $table) {
            $table->id();

            //model_id
            $table->unsignedBigInteger('model_id');

            //barcode
            $table->string('barcode')->unique();

            //note
            $table->text('note')->nullable();

            //fk
            $table->foreign('model_id')->references('id')->on('goods');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_packages');
    }
};
