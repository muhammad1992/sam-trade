<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('device_models', function (Blueprint $table) {
            $table->id();

            //name
            $table->string('name')->unique();

            //type_id
            $table->unsignedBigInteger('type_id');

            //fk
            $table->foreign('type_id')->references('id')->on('device_types');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_models');
    }
};
