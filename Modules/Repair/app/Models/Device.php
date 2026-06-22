<?php

namespace Modules\Repair\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Repair\Database\Factories\DeviceFactory;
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
        'status',
    ];

    protected $casts = [
        'status' => DeviceStatusEnum::class,
    ];

    public function model(): BelongsTo
    {
        return $this->belongsTo(DeviceModel::class);
    }
}
