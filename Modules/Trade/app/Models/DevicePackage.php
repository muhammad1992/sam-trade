<?php

namespace Modules\Trade\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Repair\Models\Device;

class DevicePackage extends Model
{
    protected $table = 'device_packages';

    protected $fillable = [
        'model_id',
        'barcode',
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
