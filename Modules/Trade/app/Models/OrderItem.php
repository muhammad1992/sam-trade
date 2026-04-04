<?php

namespace Modules\Trade\Models;

use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Inventory\Models\Warehouse;
use Modules\Repair\Models\Device;
use Modules\Trade\Observers\OrderItemObserver;

#[ObservedBy([OrderItemObserver::class])]
/**
 * @mixin IdeHelperOrderItem
 */
class OrderItem extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'order_id',
        'item_id',
        'warehouse_id',
        'amount',
        'price',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'price' => 'decimal:2',
        'warehouse_id' => 'integer',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class)->withTrashed();
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function devices(): BelongsToMany
    {
        return $this->belongsToMany(Device::class, 'order_item_devices')->withTimestamps();
    }
}
