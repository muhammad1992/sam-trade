<?php

namespace Modules\Inventory\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Repair\Models\DevicePart;
use Modules\Repair\Models\Repair;

class RepairUsedPart extends Model
{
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
        return $this->belongsTo(Repair::class,'repair_id','id');
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class,'warehouse_id','id');
    }
    public function part(): BelongsTo
    {
        return $this->belongsTo(DevicePart::class,'part_id','id');
    }
}
