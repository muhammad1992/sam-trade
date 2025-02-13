<?php

namespace Modules\Cash\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @mixin IdeHelperCashboxBalance
 */
class CashboxBalance extends Model
{
    protected $fillable = [
        'date',
        'cashbox_id',
        'currency_id',
        'amount'
    ];

    protected $casts = [
        'date' => 'date:Y-m-d',
        'amount' => 'decimal:2'
    ];

    public function cashbox(): BelongsTo
    {
        return $this->belongsTo(Cashbox::class);
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }
}
