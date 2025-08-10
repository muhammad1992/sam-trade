<?php

namespace Modules\Trade\Models;

use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Cash\Models\Currency;
use Modules\Cash\Models\CurrencyRate;
use Modules\Trade\Enums\OrderStatusesEnum;
use Modules\Trade\Observers\OrderObserver;

#[ObservedBy([OrderObserver::class])]
/**
 * @mixin IdeHelperOrder
 */
class Order extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'date',
        'customer_id',
        'status',
        'currency_id',
        'discount',
        'note',
        'debt'
    ];

    protected $casts = [
        'date' => 'date',
        'status' => OrderStatusesEnum::class,
        'currency_id' => 'integer',
        'discount' => 'float',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(OrderPayment::class);
    }

    /**
     * Get the user's first name.
     */
    protected function summa(): Attribute
    {
        return Attribute::make(
            get: fn() => $this->items->sum(function ($item) {
                return $item->amount * $item->price;
            }),
        );
    }

    /**
     * Get the user's first name.
     */
    protected function paid(): Attribute
    {
        return Attribute::make(
            get: function () {
                $paid = 0;
                foreach ($this->payments as $payment) {
                    $amount = (float)$payment['amount'] ?? 0;
                    if ($amount > 0) {
                        $currencyId = $payment['currency_id'] ?? 1;

                        if ($currencyId == Currency::UZS_ID) {
                            $paid += $amount;
                        } elseif ($currencyId == Currency::USD_ID) {
                            $currencyRate = (int)CurrencyRate::getRate(substr($payment['date'], 0, 10));
                            $paid += ($amount * $currencyRate);
                        }
                    }
                }

                return $paid;
            },
        );
    }


    public function calculateDebt($update = true): float
    {
        $summa = (double)$this->summa;

        $paid = (double)$this->paid;

        $debt = $summa - $paid;

        if ($update) {
            Order::find($this->id)?->updateQuietly(['debt' => $debt]);
        }

        return $debt;
    }
}
