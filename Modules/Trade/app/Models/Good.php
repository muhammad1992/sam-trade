<?php

namespace Modules\Trade\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Cash\Models\Currency;

/**
 * @mixin IdeHelperGood
 */
class Good extends Model
{
    use HasFactory;

    public $table = 'goods';

    protected $fillable = [
        'name',
        'sort_order',
        'units_per_package',
        'status',
        'cost',
        'price',
        'currency_id',
    ];

    protected $casts = [
        'cost' => 'decimal:2',
        'price' => 'decimal:2',
        'sort_order' => 'integer',
        'units_per_package' => 'integer',
    ];

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }
}
