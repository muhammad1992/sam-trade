<?php

namespace Modules\Trade\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Cash\Models\Currency;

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
    ];

    protected $casts = [
        'date' => 'date',
        'amount' => 'decimal:2',
        'balance' => 'decimal:2',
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

    public static function getLatestBalance(int $customerId, int $currencyId): float
    {
        return self::where('customer_id', $customerId)
            ->where('currency_id', $currencyId)
            ->latest('date')
            ->latest('id')
            ->first()
            ?->balance ?? 0;
    }
}