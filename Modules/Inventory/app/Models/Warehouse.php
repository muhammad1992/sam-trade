<?php

namespace Modules\Inventory\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Inventory\database\factories\WarehouseFactory;

/**
 * @mixin IdeHelperWarehouse
 */
class Warehouse extends Model
{
    use HasFactory;

    const MainId = 1;

    protected static function newFactory(): WarehouseFactory
    {
        return WarehouseFactory::new();
    }

    protected $fillable = [
        'name',
        'status',
    ];

    public function receipt(): HasMany
    {
        return $this->hasMany(Receipt::class);
    }

    public function outFlow(): HasMany
    {
        return $this->hasMany(OutFlow::class);
    }
}
