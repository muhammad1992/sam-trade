<?php

namespace Modules\Repair\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Repair\Database\Factories\DeviceFactory;
use Modules\Trade\Models\Device as TradeDevice;
use Modules\Trade\Services\DeviceStatusService;

/**
 * @mixin IdeHelperDevice
 */
class Device extends Model
{
    use HasFactory;

    public function save(array $options = []): bool
    {
        return $this->getConnection()->transaction(function () use ($options): bool {
            $statuses = app(DeviceStatusService::class);
            if (! $this->exists) {
                $device = $statuses->register(trim((string) $this->factory_number), (int) $this->model_id);
                $this->exists = true;
                $this->wasRecentlyCreated = $device->wasRecentlyCreated;
            } else {
                $device = TradeDevice::query()->lockForUpdate()->findOrFail($this->getKey());
                if ($this->isDirty('factory_number') && $this->factory_number !== $device->barcode) {
                    throw ValidationException::withMessages(['factory_number' => 'Заводской номер зарегистрированного устройства нельзя изменить.']);
                }
                if ($this->isDirty('model_id') && (int) $this->model_id !== (int) $device->model_id) {
                    $statuses->recordPlacement($device, $this, 'repair-model:'.Str::uuid(), $device->device_package_id, (int) $this->model_id);
                }
            }
            $this->setRawAttributes($device->getAttributes(), true);

            return parent::save($options);
        });
    }

    public function delete(): ?bool
    {
        $device = TradeDevice::query()->findOrFail($this->getKey());
        $deleted = $device->delete();
        if ($deleted) {
            $this->exists = false;
        }

        return $deleted;
    }

    protected static function newFactory(): DeviceFactory
    {
        return DeviceFactory::new();
    }

    protected $fillable = [
        'factory_number',
        'model_id',
    ];

    public function model(): BelongsTo
    {
        return $this->belongsTo(DeviceModel::class);
    }
}
