<?php

namespace Modules\Inventory\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Repair\Models\DevicePart;

class Receipt extends Model
{

    protected $table = 'receipts';

    protected $fillable = [
        'date',
        'warehouse_id',
        'item_id',
        'amount',
        'cost',
        'note',
    ];

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }
    public function item(): BelongsTo
    {
        return $this->belongsTo(DevicePart::class,'item_id');
    }
}
