<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * To'lov maydonlari device_returns header'idan device_return_payments
     * jadvaliga ko'chirildi. Allaqachon migratsiya qilingan bazalarda eski
     * ustunlarni (amount, currency_id, cashbox_id, expense_id) tushiramiz.
     * `hasColumn` guard — yangi (toza) bazada bu no-op bo'ladi.
     */
    public function up(): void
    {
        Schema::table('device_returns', function (Blueprint $table) {
            foreach (['currency_id', 'cashbox_id', 'expense_id'] as $column) {
                if (Schema::hasColumn('device_returns', $column)) {
                    $table->dropConstrainedForeignId($column);
                }
            }

            if (Schema::hasColumn('device_returns', 'amount')) {
                $table->dropColumn('amount');
            }
        });
    }

    public function down(): void
    {
        Schema::table('device_returns', function (Blueprint $table) {
            if (! Schema::hasColumn('device_returns', 'amount')) {
                $table->decimal('amount', 20, 2)->default(0);
            }
            if (! Schema::hasColumn('device_returns', 'currency_id')) {
                $table->foreignId('currency_id')->nullable()->constrained('currencies');
            }
            if (! Schema::hasColumn('device_returns', 'cashbox_id')) {
                $table->foreignId('cashbox_id')->nullable()->constrained('cashboxes');
            }
            if (! Schema::hasColumn('device_returns', 'expense_id')) {
                $table->foreignId('expense_id')->nullable()->constrained('expenses')->nullOnDelete();
            }
        });
    }
};
