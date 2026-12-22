<?php

namespace Modules\Inventory\Models;

use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Inventory\database\factories\OutFlowFactory;
use Modules\Inventory\Observers\OutFlowObserver;
use Modules\Trade\Models\Device;

#[ObservedBy([OutFlowObserver::class])]
/**
 * @mixin IdeHelperOutFlow
 */
class OutFlow extends Model
{
    use HasFactory;
    use SoftDeletes;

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

    public function delete(): ?bool
    {
        return $this->getConnection()->transaction(fn (): ?bool => parent::delete());
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id', 'id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'item_id', 'id');
    }

    /**
     * Hisobdan chiqarilgan qurilmalar. `affects_stock = false` — qoldiqqa qayta
     * qo'shilmagan (mijozdan qaytgan) brak: uning faqat statusi o'zgaradi.
     */
    public function devices(): BelongsToMany
    {
        return $this->belongsToMany(Device::class, 'outflow_devices', 'outflow_id', 'device_id')
            ->withPivot('affects_stock')
            ->withTimestamps();
    }
}
