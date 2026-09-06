<?php

namespace Modules\Trade\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $device_id
 * @property int $from_model_id
 * @property int $to_model_id
 * @property int|null $device_package_id
 */
class ModuleReplacementDevice extends Model
{
    protected $fillable = [
        'device_id',
        'from_model_id',
        'to_model_id',
        'device_package_id',
    ];

    public function replacement(): BelongsTo
    {
        return $this->belongsTo(ModuleReplacement::class, 'module_replacement_id');
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    public function fromModel(): BelongsTo
    {
        return $this->belongsTo(Good::class, 'from_model_id');
    }

    public function toModel(): BelongsTo
    {
        return $this->belongsTo(Good::class, 'to_model_id');
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(DevicePackage::class, 'device_package_id');
    }
}
