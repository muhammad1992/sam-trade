<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('device_parts', function (Blueprint $table) {
            $table->id();

            //category_id
            $table->unsignedBigInteger('category_id')->nullable();

            //name
            $table->string('name')->unique();

            //title_uz
            $table->string('title_uz')->nullable();

            //title_ru
            $table->string('title_ru')->nullable();

            //description_uz
            $table->text('description_uz')->nullable();

            //description_ru
            $table->text('description_ru')->nullable();

            //status
            $table->tinyInteger('status')->default(1);

            $table->foreign('category_id')->references('id')->on('device_categories')->onDelete('cascade');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_parts');
    }
};
