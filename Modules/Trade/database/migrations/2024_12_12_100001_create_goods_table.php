<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Modules\Cash\Models\Currency;

return new class extends Migration
{
    public function up()
    {
        Schema::create('goods', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->integer('sort_order')->default(0);
            $table->string('status')->default('active');
            $table->decimal('cost', 14, 2)->nullable();
            $table->decimal('price', 14, 2)->nullable();
            $table->foreignId('currency_id')->default(Currency::UZS_ID)->constrained('currencies');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('goods');
    }
};
