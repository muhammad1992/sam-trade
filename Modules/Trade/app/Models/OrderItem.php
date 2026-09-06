<?php

namespace Modules\Trade\Models;

use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Inventory\Models\Warehouse;
use Modules\Trade\Observers\OrderItemObserver;

#[ObservedBy([OrderItemObserver::class])]
/**
 * @mixin IdeHelperOrderItem
 */
class OrderItem extends Model
{
    public bool $processingDeviceLifecycle = false;

    use SoftDeletes {
        restore as protected restoreWithoutTransaction;
    }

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
        'order_id',
        'item_id',
        'warehouse_id',
        'amount',
        'price',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'price' => 'decimal:2',
        'warehouse_id' => 'integer',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class)->withTrashed();
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function devices(): BelongsToMany
    {
        return $this->belongsToMany(Device::class, 'order_item_devices')->withTimestamps();
    }
}
