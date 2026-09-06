<?php

namespace Modules\Trade\Models;

use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Cash\Models\Currency;
use Modules\Inventory\Models\Warehouse;
use Modules\Trade\Enums\OrderStatusesEnum;
use Modules\Trade\Observers\OrderObserver;

#[ObservedBy([OrderObserver::class])]
/**
 * @mixin IdeHelperOrder
 */
class Order extends Model
{
    use SoftDeletes {
        restore as protected restoreWithoutTransaction;
    }

    public bool $processingDeviceLifecycle = false;

    public function save(array $options = []): bool
    {
        return $this->getConnection()->transaction(function () use ($options): bool {
            if ($this->exists) {
                static::withTrashed()->whereKey($this->getKey())->lockForUpdate()->first();
            }

            return parent::save($options);
        });
    }

    public function delete(): ?bool
    {
        return $this->getConnection()->transaction(function (): ?bool {
            $current = static::withTrashed()->lockForUpdate()->find($this->getKey());
            if ($current === null) {
                return null;
            }
            $this->setRawAttributes($current->getAttributes(), true);
            if ($this->trashed() && ! $this->isForceDeleting()) {
                return true;
            }

            return parent::delete();
        });
    }

    public function restore(): bool
    {
        return $this->getConnection()->transaction(function (): bool {
            $current = static::withTrashed()->lockForUpdate()->findOrFail($this->getKey());
            $this->setRawAttributes($current->getAttributes(), true);
            if (! $this->trashed()) {
                return true;
            }

            return $this->restoreWithoutTransaction();
        });
    }

    protected $fillable = [
        'date',
        'customer_id',
        'warehouse_id',
        'status',
        'currency_id',
        'discount',
        'note',
        'delivery_information',
        'payment_status',
        'total_amount',
        'paid_amount',
        'remaining_amount',
    ];

    protected $casts = [
        'date' => 'date',
        'deleted_relationships' => 'array',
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
}
