<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Modules\Inventory\Models\Item;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('sales', function (Blueprint $table) {
            $table->id();

            //date
            $table->date('date');

            //warehouse_id
            $table->unsignedBigInteger('warehouse_id');

            //item_id
            $table->unsignedBigInteger('item_id');

            //price
            $table->decimal('price', 10, 2)->nullable();

            //amount
            $table->integer('amount');

            //note
            $table->integer('note');

            $table->foreign('warehouse_id')->references('id')->on('warehouses');
            $table->foreign('item_id')->references('id')->on((new Item)->table);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sales');
    }
};
