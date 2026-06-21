<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Repair moduli o'chirilgan bo'lsa repair_used_parts jadvali bo'lmaydi — o'tkazib yuboramiz.
        if (! Schema::hasTable('repair_used_parts') || Schema::hasColumn('repair_used_parts', 'warehouse_id')) {
            return;
        }

        Schema::table('repair_used_parts', function (Blueprint $table) {
            $table->unsignedBigInteger('warehouse_id');

            $table->foreign('warehouse_id')->references('id')->on('warehouses');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('repair_used_parts')) {
            return;
        }

        Schema::table('repair_used_parts', function (Blueprint $table) {
            $table->dropForeign(['warehouse_id']);
            $table->dropColumn('warehouse_id');
        });
    }
};
