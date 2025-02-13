<?php

namespace Modules\Repair\Models;

use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Cash\Models\Currency;
use Modules\Repair\Database\Factories\RepairPaymentFactory;
use Modules\Repair\Observers\RepairPaymentObserver;

#[ObservedBy([RepairPaymentObserver::class])]
/**
 * @mixin IdeHelperRepairPayment
 */
class RepairPayment extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected static function newFactory(): RepairPaymentFactory
    {
        return RepairPaymentFactory::new();
    }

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
