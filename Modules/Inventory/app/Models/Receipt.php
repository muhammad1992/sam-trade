<?php

namespace Modules\Inventory\Models;

use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Inventory\database\factories\ReceiptFactory;
use Modules\Inventory\Observers\ReceiptObserver;
use Modules\Trade\Models\Device;

#[ObservedBy([ReceiptObserver::class])]
/**
 * @mixin IdeHelperReceipt
 */
class Receipt extends Model
{
    use HasFactory, SoftDeletes;

    protected static function newFactory(): ReceiptFactory
    {
        return ReceiptFactory::new();
    }

    protected $table = 'receipts';

    protected $fillable = [
        'date',
        'warehouse_id',
        'item_id',
        'amount',
        'cost',
        'note',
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
        return $this->belongsTo(Item::class, 'item_id');
    }

    public function devices(): BelongsToMany
    {
        return $this->belongsToMany(Device::class, 'receipt_devices')->withTimestamps();
    }
}
