<?php

namespace Modules\Repair\Models;

use IbrahimBougaoua\FilamentSortOrder\Traits\SortOrder;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Modules\Inventory\Models\OutFlow;
use Modules\Inventory\Models\Receipt;
use Modules\Repair\Database\Factories\DevicePartFactory;
use Modules\Repair\Observers\DevicePartObserver;

#[ObservedBy([DevicePartObserver::class])]
/**
 * @mixin IdeHelperDevicePart
 */
class DevicePart extends Model
{
    use HasFactory, SortOrder;

    protected static function newFactory(): DevicePartFactory
    {
        return DevicePartFactory::new();
    }

    protected $fillable = [
        'name',
        'price',
        'title_uz',
        'title_ru',
        'description_uz',
        'description_ru',
        'status',
    ];

    public function types(): BelongsToMany
    {
        return $this->belongsToMany(DeviceType::class, 'device_part_type', 'part_id', 'type_id');
    }

    public function receipts()
    {
        return $this->hasMany(Receipt::class, 'item_id', 'id');
    }

    public function outFlows()
    {
        return $this->hasMany(OutFlow::class, 'item_id', 'id');
    }

    public function repairUsedPart()
    {
        return $this->hasMany(RepairUsedPart::class);
    }
}
