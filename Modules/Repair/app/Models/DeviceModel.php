<?php

namespace Modules\Repair\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Repair\Database\Factories\DeviceModelFactory;

/**
 * @mixin IdeHelperDeviceModel
 */
class DeviceModel extends Model
{
    use HasFactory;

    protected static function newFactory(): DeviceModelFactory
    {
        return DeviceModelFactory::new();
    }

    protected $fillable = [
        'type_id',
        'name',
    ];

    public function type(): BelongsTo
    {
        return $this->belongsTo(DeviceType::class, 'type_id');
    }
}
