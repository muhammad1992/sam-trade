<?php

namespace Modules\Repair\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Repair\Database\Factories\DeviceTypeFactory;

class DeviceType extends Model
{
    use HasFactory;

    protected static function newFactory(): DeviceTypeFactory
    {
        return DeviceTypeFactory::new();
    }

    protected $fillable = [
        'name',
        'title_uz',
        'title_ru',
        'description_uz',
        'description_ru',
        'status',
    ];

    public function models(): HasMany
    {
        return $this->hasMany(DeviceModel::class);
    }

    public function services(): HasMany
    {
        return $this->hasMany(Service::class, 'type_id')
            ->orderBy('name');
    }

    public function parts(): HasMany
    {
        return $this->hasMany(DevicePart::class, 'type_id')
            ->orderBy('name');
    }
}
