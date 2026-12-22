<?php

namespace Modules\Cash\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Modules\Cash\Database\Factories\CashboxFactory;
use Modules\Repair\Models\RepairPayment;
use Modules\Trade\Models\DeviceReturnPayment;
use Modules\Trade\Models\OrderChange;
use Modules\Trade\Models\OrderPayment;

/**
 * @mixin IdeHelperCashbox
 */
class Cashbox extends Model
{
    use HasFactory;

    const int DEFAULT_ID = 1;

    const string STATUS_ACTIVE = 'active';

    const string STATUS_ARCHIVE = 'archive';

    protected static function newFactory(): CashboxFactory
    {
        return CashboxFactory::new();
    }

    protected $fillable = [
        'name',
        'category_id',
        'sort_order',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function statusOptions(): array
    {
        return [
            self::STATUS_ACTIVE => 'Активная',
            self::STATUS_ARCHIVE => 'Архивная',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(CashboxCategory::class, 'category_id');
    }

    public static function incomesQuery($date_from, $date_to, $cashboxId = null): Builder
    {
        $incomeQuery = Income::query();
        if ($cashboxId) {
            $incomeQuery->where('cashbox_id', $cashboxId);
        }
        $incomeQuery->select([
            DB::raw("'incomes' as source"),
            DB::raw('"incomes"."id"::TEXT as id'),
            'date',
            'currency_id',
            DB::raw('NULL as item_id'),
            'amount',
            'note',
            'cashbox_id',
            'created_at',
            DB::raw("'income' as type"),
        ])
            ->whereBetween('date', [$date_from, $date_to]);

        $repairPaymentQuery = RepairPayment::query();
        if ($cashboxId) {
            $repairPaymentQuery->where('cashbox_id', $cashboxId);
        }
        $repairPaymentQuery->select([
            DB::raw("'repair_payments' as source"),
            DB::raw('"repair_payments"."id"::TEXT as id'),
            'date',
            'currency_id',
            DB::raw('NULL as item_id'),
            'amount',
            DB::raw('NULL as note'),
            'cashbox_id',
            'created_at',
            DB::raw("'repair_payment' as type"),
        ])->whereBetween('date', [$date_from, $date_to]);

        $cashboxTransferQuery = CashboxTransfer::query();
        if ($cashboxId) {
            $cashboxTransferQuery->where('to_cashbox_id', $cashboxId);
        }
        $cashboxTransferQuery->select([
            DB::raw("'cashbox_transfers' as source"),
            DB::raw('"cashbox_transfers"."id"::TEXT as id'),
            'date',
            'currency_id',
            DB::raw('NULL as item_id'),
            'amount',
            'note',
            'to_cashbox_id as cashbox_id',
            'created_at',
            DB::raw("'cashbox_transfer' as type"),
        ])->whereBetween('date', [$date_from, $date_to]);

        $currencyExchangeQuery = CurrencyExchange::query();
        if ($cashboxId) {
            $currencyExchangeQuery->where('cashbox_id', $cashboxId);
        }
        $currencyExchangeQuery->select([
            DB::raw("'currency_exchanges' as source"),
            DB::raw('"currency_exchanges"."id"::TEXT as id'),
            'date',
            'to_currency_id as currency_id',
            DB::raw('NULL as item_id'),
            'to_amount as amount',
            'note',
            'cashbox_id',
            'created_at',
            DB::raw("'currency_exchange' as type"),
        ])->whereBetween('date', [$date_from, $date_to]);

        $orderPaymentQuery = OrderPayment::query();
        if ($cashboxId) {
            $orderPaymentQuery->where('cashbox_id', $cashboxId);
        }
        $orderPaymentQuery->select([
            DB::raw("'order_payments' as source"),
            DB::raw('"order_payments"."id"::TEXT as id'),
            'date',
            'currency_id',
            DB::raw('"order_payments"."order_id"::TEXT as item_id'),
            'amount',
            DB::raw('NULL as note'),
            'cashbox_id',
            'created_at',
            DB::raw("'order_payment' as type"),
        ])->whereBetween('date', [$date_from, $date_to]);

        return $incomeQuery
            ->unionAll($cashboxTransferQuery)
            ->unionAll($currencyExchangeQuery)
            ->unionAll($orderPaymentQuery)
            ->unionAll($repairPaymentQuery);
    }

    public static function expensesQuery($date_from, $date_to, $cashboxId = null): Builder
    {
        $expenseQuery = Expense::query();
        if ($cashboxId) {
            $expenseQuery->where('cashbox_id', $cashboxId);
        }
        $expenseQuery->select([
            DB::raw("'expenses' as source"),
            DB::raw('"expenses"."id"::TEXT as id'),
            'date',
            'currency_id',
            'category_id',
            DB::raw('NULL as item_id'),
            'amount',
            'note',
            'cashbox_id',
            'created_at',
            DB::raw("'expense' as type"),
        ])->whereBetween('date', [$date_from, $date_to]);

        $cashboxTransferQuery = CashboxTransfer::query();
        if ($cashboxId) {
            $cashboxTransferQuery->where('from_cashbox_id', $cashboxId);
        }
        $cashboxTransferQuery->select([
            DB::raw("'cashbox_transfers' as source"),
            DB::raw('"cashbox_transfers"."id"::TEXT as id'),
            'date',
            'currency_id',
            DB::raw('CAST(NULL AS BIGINT) as category_id'),
            DB::raw('NULL as item_id'),
            'amount',
            'note',
            'from_cashbox_id as cashbox_id',
            'created_at',
            DB::raw("'cashbox_transfer' as type"),
        ])->whereBetween('date', [$date_from, $date_to]);

        $currencyExchangeQuery = CurrencyExchange::query();
        if ($cashboxId) {
            $currencyExchangeQuery->where('cashbox_id', $cashboxId);
        }
        $currencyExchangeQuery->select([
            DB::raw("'currency_exchanges' as source"),
            DB::raw('"currency_exchanges"."id"::TEXT as id'),
            'date',
            'from_currency_id as currency_id',
            DB::raw('CAST(NULL AS BIGINT) as category_id'),
            DB::raw('NULL as item_id'),
            'from_amount as amount',
            'note',
            'cashbox_id',
            'created_at',
            DB::raw("'currency_exchange' as type"),
        ])->whereBetween('date', [$date_from, $date_to]);

        $orderChangeQuery = OrderChange::query();
        if ($cashboxId) {
            $orderChangeQuery->where('cashbox_id', $cashboxId);
        }
        $orderChangeQuery->select([
            DB::raw("'order_changes' as source"),
            DB::raw('"order_changes"."id"::TEXT as id'),
            'date',
            'currency_id',
            DB::raw('CAST(NULL AS BIGINT) as category_id'),
            DB::raw('"order_changes"."order_id"::TEXT as item_id'),
            'amount',
            DB::raw('NULL as note'),
            'cashbox_id',
            'created_at',
            DB::raw("'order_change' as type"),
        ])->whereBetween('date', [$date_from, $date_to]);

        // Возврат: mijozga qaytarilgan pul kassadan расход bo'lib chiqadi.
        $deviceReturnPaymentQuery = DeviceReturnPayment::query();
        if ($cashboxId) {
            $deviceReturnPaymentQuery->where('cashbox_id', $cashboxId);
        }
        $deviceReturnPaymentQuery->select([
            DB::raw("'device_return_payments' as source"),
            DB::raw('"device_return_payments"."id"::TEXT as id'),
            'date',
            'currency_id',
            DB::raw('CAST(NULL AS BIGINT) as category_id'),
            DB::raw('"device_return_payments"."device_return_id"::TEXT as item_id'),
            'amount',
            DB::raw('
                (
                    Select concat_ws(\' \', \'Возврат:\', device_returns.returner_name, device_return_payments.note) from device_returns
                    where device_returns.id=device_return_payments.device_return_id
                ) as note
             '),
            'cashbox_id',
            'created_at',
            DB::raw("'device_return_payment' as type"),
        ])->whereBetween('date', [$date_from, $date_to]);

        $unionQuery = $expenseQuery
            ->unionAll($cashboxTransferQuery)
            ->unionAll($currencyExchangeQuery)
            ->unionAll($orderChangeQuery)
            ->unionAll($deviceReturnPaymentQuery);

        return $unionQuery;
    }
}
