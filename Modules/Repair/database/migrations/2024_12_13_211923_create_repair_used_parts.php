<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('repair_used_parts', function (Blueprint $table) {
            $table->id();

            //repair_id
            $table->unsignedBigInteger('repair_id');

            //part_id
            $table->unsignedBigInteger('part_id');

            //amount
            $table->integer('amount')->default(1);

            //price
            $table->decimal('price', 10, 2);

            //fk
            $table->foreign('repair_id')->references('id')->on('repairs');
            $table->foreign('part_id')->references('id')->on('device_parts');

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('repair_used_parts');
    }
};
