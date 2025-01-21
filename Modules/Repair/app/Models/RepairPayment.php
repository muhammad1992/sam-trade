<?php

namespace Modules\Repair\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Cash\Models\Currency;

class RepairPayment extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'repair_id',
        'date',
        'for_diagnostics',
        'currency_id',
        'amount',
        'cashbox_id',
        'amount_uzs',
    ];

    protected $casts = [
        'date' => 'date',
        'for_diagnostics' => 'boolean',
        'amount' => 'float',
        'amount_uzs' => 'float',
    ];

    public function repair(): BelongsTo
    {
        return $this->belongsTo(Repair::class);
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    public function cashbox(): BelongsTo
    {
        return $this->belongsTo(Cashbox::class);
    }
}
