<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('debt_ledgers', function (Blueprint $table) {
            // Opening balance va reference type uchun
            $table->boolean('is_opening_balance')->default(false)->after('currency_id');
            $table->string('reference_type', 50)->after('is_opening_balance')
                ->comment('opening|order|payment|change|adjustment');

            //change = refund
            //adjustment - ? bu qayerda ishlatildi

            // Index for better query performance
            $table->index('is_opening_balance');
            $table->index('reference_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('debt_ledgers', function (Blueprint $table) {
            $table->dropColumn(['is_opening_balance', 'reference_type']);
        });
    }
};
