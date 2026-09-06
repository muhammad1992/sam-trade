<?php

namespace Modules\Inventory\Models;

use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Inventory\database\factories\ReceiptFactory;
use Modules\Inventory\Observers\ReceiptObserver;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\DeviceStatusOperation;

#[ObservedBy([ReceiptObserver::class])]
/**
 * @mixin IdeHelperReceipt
 */
class Receipt extends Model
{
    use HasFactory;
    use SoftDeletes {
        restore as protected restoreSoftDeleted;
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

            return $this->restoreSoftDeleted();
        });
    }

    protected static function newFactory(): ReceiptFactory
    {
        return ReceiptFactory::new();
    }

    protected $table = 'receipts';

    protected $fillable = [
        'date',
        'warehouse_id',
        'item_id',
        'amount',
        'cost',
        'note',
    ];

    protected $casts = [
        'date' => 'date',
    ];

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'item_id');
    }

    public function devices(): BelongsToMany
    {
        return $this->belongsToMany(Device::class, 'receipt_devices')->withTimestamps();
    }

    public function statusOperations(): MorphMany
    {
        return $this->morphMany(DeviceStatusOperation::class, 'source');
    }

    /**
     * Receipt membership includes legacy links, but excludes explicitly removed serials.
     *
     * @return list<int>
     */
    public function activeDeviceIds(): array
    {
        $operations = $this->statusOperations()->where('operation_type', 'receipt')->get();
        $legacyIds = $this->devices()->pluck('devices.id')->diff($operations->pluck('device_id'));

        return $legacyIds->merge($operations->whereNull('cancelled_at')->pluck('device_id'))
            ->unique()->sort()->values()->all();
    }
}
