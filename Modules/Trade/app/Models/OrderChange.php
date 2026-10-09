<?php

namespace Modules\Trade\Models;

use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\Currency;
use Modules\Trade\Observers\OrderChangeObserver;

#[ObservedBy([OrderChangeObserver::class])]
class OrderChange extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'order_id',
        'date',
        'amount',
        'amount_uzs',
        'exchange_rate',
        'currency_id',
        'cashbox_id',
    ];

    protected $casts = [
        'amount_uzs' => 'float',
        'exchange_rate' => 'float',
        'date' => 'date:Y-m-d',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    public function cashbox(): BelongsTo
    {
        return $this->belongsTo(Cashbox::class);
    }
}
