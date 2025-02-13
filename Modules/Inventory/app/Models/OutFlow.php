<?php

namespace Modules\Inventory\Models;

use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Inventory\database\factories\OutFlowFactory;
use Modules\Inventory\Observers\OutFlowObserver;
use Modules\Repair\Models\DevicePart;

#[ObservedBy([OutFlowObserver::class])]
/**
 * @mixin IdeHelperOutFlow
 */
class OutFlow extends Model
{
    use HasFactory;

    protected static function newFactory(): OutFlowFactory
    {
        return OutFlowFactory::new();
    }

    protected $table = 'outflow';

    protected $fillable = [
        'date',
        'warehouse_id',
        'item_id',
        'amount',
        'note',
    ];

    protected $casts = [
        'date' => 'date',
    ];

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id', 'id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(DevicePart::class, 'item_id', 'id');
    }
//

}
