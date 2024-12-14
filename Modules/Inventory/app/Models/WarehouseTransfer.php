<?php

namespace Modules\Inventory\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\Repair\Models\DevicePart;

class WarehouseTransfer extends Model
{
    protected $table = 'warehouse_transfers';

    protected $fillable = [
        'date',
        'from_warehouse_id',
        'to_warehouse_id',
        'item_id',
        'amount',
        'note',
    ];

    public function fromWarehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }
    public function toWarehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }
    public function item()
    {
        return $this->belongsTo(DevicePart::class,'item_id');
    }
}
