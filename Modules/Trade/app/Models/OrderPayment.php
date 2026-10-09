<?php

namespace Modules\Trade\Models;

use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\Currency;
use Modules\Trade\Database\Factories\OrderPaymentFactory;
use Modules\Trade\Observers\OrderPaymentObserver;

#[ObservedBy([OrderPaymentObserver::class])]
/**
 * @mixin IdeHelperOrderPayment
 */
class OrderPayment extends Model
{
    use HasFactory;
    use SoftDeletes;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'customer_id',
        'order_id',
        'date',
        'currency_id',
        'amount',
        'cashbox_id',
        'amount_uzs',
        'exchange_rate',
        'note',
    ];

    protected $casts = [
        'amount_uzs' => 'float',
        'exchange_rate' => 'float',
        'amount' => 'decimal:2',
        'date' => 'date:Y-m-d',
    ];

    protected static function newFactory(): OrderPaymentFactory
    {
        return OrderPaymentFactory::new();
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function cashbox(): BelongsTo
    {
        return $this->belongsTo(Cashbox::class, 'cashbox_id');
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class, 'payment_id');
    }
}
