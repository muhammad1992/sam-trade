<?php

namespace Modules\Trade\Models;

use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Cash\Models\Currency;
use Modules\Trade\Observers\DebtLedgerObserver;

#[ObservedBy(DebtLedgerObserver::class)]
class DebtLedger extends Model
{
    protected $table = 'debt_ledgers';

    protected $fillable = [
        'customer_id',
        'order_id',
        'payment_id',
        'date',
        'type',
        'amount',
        'balance',
        'currency_id',
        'description',
        'is_opening_balance',
        'reference_type'
    ];

    protected $casts = [
        'date' => 'date',
        'amount' => 'decimal:2',
        'balance' => 'decimal:2',
        'is_opening_balance' => 'boolean'
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(OrderPayment::class, 'payment_id');
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    /**
     * Get latest balance - deprecated, use DebtLedgerService::getLatestBalanceByCurrency() instead
     * @deprecated Use DebtLedgerService::getLatestBalanceByCurrency()
     */
    public static function getLatestBalance(int $customerId, int $currencyId): float
    {
        // Backward compatibility uchun saqlanmoqda
        // Yangi kodda DebtLedgerService::getLatestBalanceByCurrency() ishlatilsin
        return app(\Modules\Trade\Services\DebtLedgerService::class)
            ->getLatestBalanceByCurrency($customerId, $currencyId);
    }
}