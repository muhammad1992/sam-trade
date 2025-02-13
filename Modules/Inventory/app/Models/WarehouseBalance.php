<?php

namespace Modules\Inventory\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Repair\Models\DevicePart;

/**
 * @mixin IdeHelperWarehouseBalance
 */
class WarehouseBalance extends Model
{
    protected $fillable = [
        'date',
        'warehouse_id',
        'item_id',
        'amount',
    ];

    protected $casts = [
        'date' => 'date',
    ];

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(DevicePart::class, 'item_id');
    }

    protected function casts(): array
    {
        return [
            'date' => 'date',
        ];
    }
}
