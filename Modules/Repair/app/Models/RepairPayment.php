<?php

namespace Modules\Repair\Models;

use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Cash\Models\Currency;
use Modules\Cash\Models\CurrencyRate;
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

    public function calculateAmountUzs($save = false): int
    {
        if ($this->currency_id == Currency::UZS_ID) {
            $amount_uzs = $this->amount;
        } else {
            $rate = (int)CurrencyRate::getRate($this->date->format('Y-m-d'), $this->currency_id) ?? 0;
            $amount_uzs = $this->amount * $rate;
        }

        $this->amount_uzs = $amount_uzs;

        if ($save) {
            $this->updateQuietly([
                'amount_uzs' => $amount_uzs,
            ]);
        }

        return $amount_uzs;
    }
}
