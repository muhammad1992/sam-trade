<?php

namespace Modules\Trade\Models;

use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\Currency;
use Modules\Inventory\Models\IdeHelperSalePayment;
use Modules\Trade\Database\Factories\OrderPaymentFactory;
use Modules\Trade\Observers\OrderPaymentObserver;

#[ObservedBy([OrderPaymentObserver::class])]
/**
 * @mixin IdeHelperSalePayment
 */
class OrderPayment extends Model
{
    use HasFactory;
    use SoftDeletes;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'order_id',
        'date',
        'currency_id',
        'amount',
        'cashbox_id',
        'amount_uzs',
    ];

    protected $casts = [
        'amount_uzs' => 'float',
        'date' => 'date:Y-m-d',
    ];

    protected static function newFactory(): OrderPaymentFactory
    {
        return OrderPaymentFactory::new();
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
}
