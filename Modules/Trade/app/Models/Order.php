<?php

namespace Modules\Trade\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Cash\Models\Currency;
use Modules\Cash\Models\CurrencyRate;

class Order extends Model
{
    protected $fillable = [
        'date',
        'customer_id',
        'note',
        'debt'
    ];

    protected $casts = [
        'date' => 'date'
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

    public function getTotalSum()
    {
        return $this->items->sum(function ($item) {
            return $item->quantity * $item->price;
        });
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
}
