<?php

namespace Modules\Trade\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

class DevicePackage extends Model
{
    protected static function booted(): void
    {
        static::deleting(function (DevicePackage $package): void {
            if ($package->devices()->exists()
                || StockConfirmation::query()->where('device_package_id', $package->id)->exists()
                || DeviceStatusOperation::query()
                    ->where('before_state->device_package_id', $package->id)
                    ->orWhere('after_state->device_package_id', $package->id)
                    ->orWhere(fn ($query) => $query->where('source_type', $package->getMorphClass())->where('source_id', $package->id))
                    ->exists()) {
                throw ValidationException::withMessages(['device_package_id' => 'Нельзя удалить коробку с устройствами или историей операций.']);
            }
        });
    }

    protected $table = 'device_packages';

    protected $fillable = [
        'model_id',
        'barcode',
        'container_number',
        'note',
    ];

    public function good(): BelongsTo
    {
        return $this->belongsTo(Good::class, 'model_id');
    }

    public function devices(): HasMany
    {
        return $this->hasMany(Device::class, 'device_package_id');
    }
}
