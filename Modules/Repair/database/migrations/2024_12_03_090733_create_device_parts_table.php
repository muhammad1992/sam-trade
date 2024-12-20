<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('device_parts', function (Blueprint $table) {
            $table->id();

            //type_id
            $table->unsignedBigInteger('type_id')->nullable();

            //name
            $table->string('name');

            //title_uz
            $table->string('title_uz')->nullable();

            //title_ru
            $table->string('title_ru')->nullable();

            // price
            $table->float('price')->nullable();

            //description_uz
            $table->text('description_uz')->nullable();

            //description_ru
            $table->text('description_ru')->nullable();

            //status
            $table->tinyInteger('status')->default(1);

            //unique
            $table->unique(['type_id', 'name']);

            //fk
            $table->foreign('type_id')->references('id')->on('device_types');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_parts');
    }
};
