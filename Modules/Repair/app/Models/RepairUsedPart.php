<?php

namespace Modules\Repair\Models;

use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Inventory\Models\Warehouse;
use Modules\Repair\Observers\RepairUsedPartObserver;

#[ObservedBy([RepairUsedPartObserver::class])]
/**
 * @mixin IdeHelperRepairUsedPart
 */
class RepairUsedPart extends Model
{
    use SoftDeletes;

    protected $table = 'repair_used_parts';

    protected $fillable = [
        'warehouse_id',
        'repair_id',
        'part_id',
        'amount',
        'price',
    ];


    public function repair(): BelongsTo
    {
        return $this->belongsTo(Repair::class, 'repair_id', 'id');
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id', 'id');
    }

    public function part(): BelongsTo
    {
        return $this->belongsTo(DevicePart::class, 'part_id', 'id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(DevicePart::class, 'part_id', 'id');
    }
}
