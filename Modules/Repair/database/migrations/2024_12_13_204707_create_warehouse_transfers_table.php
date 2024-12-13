<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('warehouse_transfers', function (Blueprint $table) {
            $table->id();

            //date
            $table->date('date');

            //from_warehouse_id
            $table->unsignedBigInteger('from_warehouse_id');

            //to_warehouse_id
            $table->unsignedBigInteger('to_warehouse_id');

            //item_id
            $table->unsignedBigInteger('item_id');

            //amount
            $table->integer('amount');

            //note
            $table->text('note')->nullable();

            //fk
            $table->foreign('from_warehouse_id')->references('id')->on('warehouses')->onDelete('cascade');
            $table->foreign('to_warehouse_id')->references('id')->on('warehouses')->onDelete('cascade');
            $table->foreign('item_id')->references('id')->on('device_parts')->onDelete('cascade');

            $table->timestamps();

            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('warehouse_transfers');
    }
};
