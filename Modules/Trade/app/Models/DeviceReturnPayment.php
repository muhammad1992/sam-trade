<?php

namespace Modules\Trade\Models;

use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\Currency;
use Modules\Trade\Observers\DeviceReturnPaymentObserver;

/**
 * Возврат bo'yicha qaytarilgan pul (order_payment kabi).
 * Kassadan расход bo'lib chiqadi.
 */
#[ObservedBy([DeviceReturnPaymentObserver::class])]
class DeviceReturnPayment extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'device_return_id',
        'date',
        'amount',
        'currency_id',
        'cashbox_id',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date:Y-m-d',
            'amount' => 'decimal:2',
        ];
    }

    public function deviceReturn(): BelongsTo
    {
        return $this->belongsTo(DeviceReturn::class);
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
