<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Modules\Inventory\Models\Item;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('receipts', function (Blueprint $table) {
            $table->id();

            //date
            $table->date('date');

            //warehouse_id
            $table->unsignedBigInteger('warehouse_id');

            //item_id
            $table->unsignedBigInteger('item_id');

            //amount
            $table->integer('amount');

            //cost
            $table->decimal('cost', 10, 2)->nullable();

            //note
            $table->text('note')->nullable();

            //fk
            $table->foreign('warehouse_id')->references('id')->on('warehouses');
            $table->foreign('item_id')->references('id')->on((new Item)->table);

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('receipts');
    }
};
