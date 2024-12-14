<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('repair_used_services', function (Blueprint $table) {
            $table->id();

            //repair_id
            $table->unsignedBigInteger('repair_id');

            //service_id
            $table->unsignedBigInteger('service_id');

            //amount
            $table->integer('amount')->default(1);

            //price
            $table->decimal('price', 10, 2);

            //fk
            $table->foreign('repair_id')->references('id')->on('repairs');
            $table->foreign('service_id')->references('id')->on('services');

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('repair_used_services');
    }
};
