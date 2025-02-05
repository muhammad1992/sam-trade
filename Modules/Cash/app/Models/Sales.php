<?php

namespace Modules\Cash\Models;

use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Cash\Database\Factories\SalesFactory;
use Modules\Cash\Observers\SaleObserver;
use Modules\Inventory\Models\Warehouse;
use Modules\Repair\Models\DevicePart;

// use Modules\Cash\Database\Factories\SalesFactory;

#[ObservedBy([SaleObserver::class])]
class Sales extends Model
{
    use HasFactory;

    protected static function newFactory(): SalesFactory
    {
        return SalesFactory::new();
    }

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'date',
        'warehouse_id',
        'item_id',
        'price',
        'amount',
        'note',
    ];

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(DevicePart::class, 'item_id');
    }
}
