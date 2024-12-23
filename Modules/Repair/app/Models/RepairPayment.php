<?php

namespace Modules\Repair\Models;

use App\Models\Currency;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RepairPayment extends Model
{
    protected $fillable = [
        'date',
        'for_diagnostics',
        'currency_id',
        'amount',
        'cashbox_id',
        'amount_uzs',
    ];

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    public function cashbox(): BelongsTo
    {
        return $this->belongsTo(Cashbox::class);
    }
}
