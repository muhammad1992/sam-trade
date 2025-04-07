<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Modules\Inventory\Models\Warehouse;
use Modules\Inventory\Models\Item;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('warehouse_balances', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->foreignIdFor(Warehouse::class);
            $table->foreignIdFor(Item::class, 'item_id');
            $table->decimal('amount');

            //timestamps
            $table->timestamps();

            //unique
            $table->unique(['date', 'warehouse_id', 'item_id']);

            //fk
            $table->foreign('warehouse_id')->references('id')->on('warehouses')->cascadeOnDelete();
            $table->foreign('item_id')->references('id')->on((new Item)->table)->cascadeOnDelete();


        });
    }

    public function down(): void
    {
        Schema::dropIfExists('warehouse_balances');
    }
};
