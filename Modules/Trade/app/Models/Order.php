<?php

namespace Modules\Trade\Models;

use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Cash\Models\Currency;
use Modules\Inventory\Models\Warehouse;
use Modules\Trade\Enums\OrderStatusesEnum;
use Modules\Trade\Filament\Resources\OrderResource\Schemas\OrderForm;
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
        'warehouse_id',
        'status',
        'currency_id',
        'discount',
        'note',
        'debt',
        'payment_status',
        'total_amount',
        'paid_amount',
        'remaining_amount'
    ];

    protected $casts = [
        'date' => 'date',
        'status' => OrderStatusesEnum::class,
        'currency_id' => 'integer',
        'warehouse_id' => 'integer',
        'discount' => 'float',
        'total_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'remaining_amount' => 'decimal:2',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(OrderPayment::class);
    }

    public function changes(): HasMany
    {
        return $this->hasMany(OrderChange::class);
    }

    public function debtLedgers(): HasMany
    {
        return $this->hasMany(DebtLedger::class);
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

                $paid = 0.0;
                foreach ($this->payments as $payment) {
                    $amount = (float)($payment['amount'] ?? 0);
                    if ($amount > 0) {
                        $fromCurrencyId = $payment->currency_id;
                        $paid += OrderForm::convertPrice($amount, $fromCurrencyId, $this->currency_id, $payment->date->format('Y-m-d'));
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

        $debt = $summa - $paid - $this->discount;

        if ($update) {
            Order::find($this->id)?->updateQuietly(['debt' => $debt]);
        }

        return $debt;
    }

//    public function updatePaymentStatus()
//    {
//        if ($this->paid_amount >= $this->total_amount) {
//            $this->payment_status = 'paid';
//        } elseif ($this->paid_amount > 0) {
//            $this->payment_status = 'partial';
//        } else {
//            $this->payment_status = 'unpaid';
//        }
//
//        $this->remaining_amount = $this->total_amount - $this->paid_amount;
//        $this->save();
//    }
}
