<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Cash\Models\Currency;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach (['order_payments', 'order_changes'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->decimal('exchange_rate', 15, 4)->nullable()->after('amount_uzs')
                    ->comment('Shu yozuv uchun dollar kursi (1 USD = N UZS)');
            });
        }

        $this->backfill();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['order_payments', 'order_changes'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropColumn('exchange_rate');
            });
        }
    }

    /**
     * Mavjud to'lov va qaytimlarga kursni yozadi.
     *
     * Avval hammasiga o'z sanasidagi jadval kursi qo'yiladi. Keyin boshqa valyutadagi sotuvga bog'langan
     * to'lovlar tekshiriladi: jadval kursi qarz daftarida yozilgan summani qayta bermasa (kurs to'lovdan keyin
     * tahrirlangan), kurs qarz daftaridagi summadan olinadi. Shunda mijoz balanslari hozirgi holicha qoladi.
     */
    public function backfill(): void
    {
        $uzsId = Currency::UZS_ID;
        $usdId = Currency::USD_ID;

        foreach (['order_payments', 'order_changes'] as $tableName) {
            DB::statement(
                "UPDATE {$tableName} AS t SET exchange_rate = (
                    SELECT r.rate FROM currency_rates AS r
                    WHERE r.currency_id = {$usdId} AND r.date <= t.date
                    ORDER BY r.date DESC LIMIT 1
                )"
            );
        }

        DB::statement(
            "UPDATE order_payments AS p
            SET exchange_rate = CASE
                WHEN p.currency_id = {$usdId} THEN l.amount / p.amount::numeric
                ELSE p.amount::numeric / l.amount
            END
            FROM orders AS o, debt_ledgers AS l
            WHERE o.id = p.order_id
                AND l.payment_id = p.id
                AND l.reference_type = 'payment'
                AND p.currency_id <> o.currency_id
                AND p.currency_id IN ({$uzsId}, {$usdId})
                AND o.currency_id IN ({$uzsId}, {$usdId})
                AND p.amount > 0
                AND l.amount > 0
                AND l.amount IS DISTINCT FROM ROUND(CASE
                    WHEN p.currency_id = {$usdId} THEN p.amount::numeric * p.exchange_rate
                    ELSE p.amount::numeric / NULLIF(p.exchange_rate, 0)
                END, 2)"
        );
    }
};
