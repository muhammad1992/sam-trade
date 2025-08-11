<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Modules\Cash\Models\Currency;
use Modules\Inventory\Models\Warehouse;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->foreignId('customer_id')->nullable()->constrained('customers');
            $table->foreignId('warehouse_id')->default(Warehouse::MainId)->constrained('warehouses');
            $table->integer('status')->default(1);
            $table->foreignId('currency_id')->default(Currency::UZS_ID)->constrained('currencies');
            $table->float('discount')->default(0);
            $table->text('note')->nullable();
            $table->bigInteger('debt')->default(0);
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
