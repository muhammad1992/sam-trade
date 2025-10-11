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
use Modules\Trade\Observers\OrderObserver;
use Modules\Trade\Services\OrderService;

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
     * Computed summa attribute - deprecated, use OrderService::calculateTotalAmount() instead
     * @deprecated Use OrderService::calculateTotalAmount()
     */
    protected function summa(): Attribute
    {
        return Attribute::make(
            get: function () {
                // Backward compatibility uchun saqlanmoqda
                // Yangi kodda OrderService::calculateTotalAmount() ishlatilsin
                return app(OrderService::class)->calculateTotalAmount($this);
            },
        );
    }

    /**
     * Computed paid attribute - deprecated, use OrderService::calculatePaidAmount() instead
     * @deprecated Use OrderService::calculatePaidAmount()
     */
    protected function paid(): Attribute
    {
        return Attribute::make(
            get: function () {
                // Backward compatibility uchun saqlanmoqda
                // Yangi kodda OrderService::calculatePaidAmount() ishlatilsin
                return app(OrderService::class)->calculatePaidAmount($this);
            },
        );
    }

    /**
     * Calculate debt - deprecated, use OrderService::calculateDebt() instead
     * @deprecated Use OrderService::calculateDebt()
     */
    public function calculateDebt($update = true): float
    {
        // Backward compatibility uchun saqlanmoqda
        // Yangi kodda OrderService::calculateDebt() ishlatilsin
        return app(OrderService::class)->calculateDebt($this, $update);
    }
}
