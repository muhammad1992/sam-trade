<?php

namespace Modules\Trade\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Modules\Inventory\Models\Receipt;
use Modules\Repair\Database\Factories\DeviceFactory;
use Modules\Repair\Models\IdeHelperDevice;
use Modules\Trade\Enums\DeviceStatusEnum;

/**
 * @mixin IdeHelperDevice
 */
class Device extends Model
{
    use HasFactory;

    protected static function newFactory(): DeviceFactory
    {
        return DeviceFactory::new();
    }

    protected $fillable = [
        'factory_number',
        'model_id',
        'device_package_id',
        'barcode',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'status' => DeviceStatusEnum::class,
        ];
    }

    public function model(): BelongsTo
    {
        return $this->belongsTo(Good::class, 'model_id');
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(DevicePackage::class, 'device_package_id');
    }

    public function receipts(): BelongsToMany
    {
        return $this->belongsToMany(Receipt::class, 'receipt_devices')->withTimestamps();
    }
}
