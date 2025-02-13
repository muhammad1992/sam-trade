<?php

namespace Modules\Inventory\Models;

use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Inventory\database\factories\SalesFactory;
use Modules\Inventory\Observers\SaleObserver;
use Modules\Repair\Models\DevicePart;

// use Modules\Cash\Database\Factories\SalesFactory;

#[ObservedBy([SaleObserver::class])]
/**
 * @mixin IdeHelperSale
 */
class Sale extends Model
{
    use HasFactory;
    use SoftDeletes;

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

    protected $casts = [
        'date' => 'date:Y-m-d',
    ];

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(DevicePart::class, 'item_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SalePayment::class, 'sale_id');
    }
}
