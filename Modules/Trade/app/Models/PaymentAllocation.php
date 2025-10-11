<?php

namespace Modules\Trade\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Cash\Models\Currency;
use App\Models\User;

class PaymentAllocation extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'payment_id',
        'order_id',
        'customer_id',
        'amount',
        'amount_in_order_currency',
        'currency_id',
        'exchange_rate',
        'allocation_date',
        'notes',
        'allocation_type',
        'created_by'
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'amount_in_order_currency' => 'decimal:2',
        'exchange_rate' => 'decimal:6',
        'allocation_date' => 'date',
        'allocation_type' => 'string'
    ];

    /**
     * Relations
     */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(OrderPayment::class, 'payment_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Scopes
     */
    public function scopeForCustomer($query, $customerId)
    {
        return $query->where('customer_id', $customerId);
    }

    public function scopeForOrder($query, $orderId)
    {
        return $query->where('order_id', $orderId);
    }

    public function scopeForPayment($query, $paymentId)
    {
        return $query->where('payment_id', $paymentId);
    }

    public function scopeByType($query, $type)
    {
        return $query->where('allocation_type', $type);
    }

    /**
     * Helper methods
     */
    public function isOpeningBalance(): bool
    {
        return $this->allocation_type === 'opening';
    }

    public function isPayment(): bool
    {
        return $this->allocation_type === 'payment';
    }

    public function isAdjustment(): bool
    {
        return $this->allocation_type === 'adjustment';
    }

    public function isRefund(): bool
    {
        return $this->allocation_type === 'refund';
    }
}