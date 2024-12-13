<?php

namespace Modules\Repair\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Repair\Database\Factories\DeviceCategoryFactory;

class DeviceCategory extends Model
{
    use HasFactory;

    protected static function newFactory(): DeviceCategoryFactory
    {
        return DeviceCategoryFactory::new();
    }

    protected $fillable = [
        'name',
        'title_uz',
        'title_ru',
        'description_uz',
        'description_ru',
        'status',
    ];

    public function services(): HasMany
    {
        return $this->hasMany(Service::class);
    }
}
