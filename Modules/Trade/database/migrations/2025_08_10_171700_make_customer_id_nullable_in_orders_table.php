<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // Change customer_id to nullable
            if (Schema::hasColumn('orders', 'customer_id')) {
                $table->bigInteger('customer_id')->unsigned()->nullable()->change();
            } else {
                $table->bigInteger('customer_id')->unsigned()->nullable()->after('status');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // Revert customer_id to not nullable
            if (Schema::hasColumn('orders', 'customer_id')) {
                $table->bigInteger('customer_id')->unsigned()->nullable(false)->change();
            }
        });
    }
};
