<?php

namespace Modules\Inventory\Models;

use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Inventory\database\factories\WarehouseTransferFactory;
use Modules\Inventory\Observers\WarehouseTransferObserver;
use Modules\Inventory\Models\Item;

#[ObservedBy([WarehouseTransferObserver::class])]
/**
 * @mixin IdeHelperWarehouseTransfer
 */
class WarehouseTransfer extends Model
{
    use HasFactory;

    protected static function newFactory(): WarehouseTransferFactory
    {
        return WarehouseTransferFactory::new();
    }

    protected $table = 'warehouse_transfers';

    protected $fillable = [
        'date',
        'from_warehouse_id',
        'to_warehouse_id',
        'item_id',
        'amount',
        'note',
    ];

    protected $casts = [
        'date' => 'date',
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
        return $this->belongsTo(Item::class, 'item_id');
    }
}
