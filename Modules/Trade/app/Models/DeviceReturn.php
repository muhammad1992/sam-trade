<?php

namespace Modules\Trade\Models;

use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Trade\Observers\DeviceReturnObserver;

#[ObservedBy([DeviceReturnObserver::class])]
class DeviceReturn extends Model
{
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
        'date',
        'returner_name',
        'is_resellable',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date:Y-m-d',
            'deleted_relationships' => 'array',
            'is_resellable' => 'boolean',
        ];
    }

    public function devices(): BelongsToMany
    {
        return $this->belongsToMany(Device::class, 'device_return_devices')->withTimestamps();
    }

    public function payments(): HasMany
    {
        return $this->hasMany(DeviceReturnPayment::class);
    }

    /**
     * Qaytarilgan umumiy pul (barcha to'lovlar yig'indisi).
     */
    protected function totalAmount(): Attribute
    {
        return Attribute::get(fn (): float => (float) $this->payments->sum('amount'));
    }
}
