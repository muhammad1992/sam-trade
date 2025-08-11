<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Modules\Cash\Models\Currency;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // Add currency_id with a default of 1 (assumed base currency, e.g., UZS)
            if (!Schema::hasColumn('orders', 'currency_id')) {
                $table->foreignId('currency_id')->default(Currency::UZS_ID)->after('status')->constrained('currencies');
            }

            // Add discount as float with default 0
            if (!Schema::hasColumn('orders', 'discount')) {
                $table->float('discount')->default(0)->after('currency_id');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (Schema::hasColumn('orders', 'discount')) {
                $table->dropColumn('discount');
            }
            if (Schema::hasColumn('orders', 'currency_id')) {
                // First drop foreign key, then the column
                $table->dropConstrainedForeignId('currency_id');
            }
        });
    }
};
