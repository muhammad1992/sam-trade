<?php

namespace Modules\Cash\Models;

use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Cash\Database\Factories\CashboxTransferFactory;
use Modules\Cash\Observers\CashboxTransferObserver;
use Modules\Repair\Models\Cashbox;

#[ObservedBy([CashboxTransferObserver::class])]
/**
 * @mixin IdeHelperCashboxTransfer
 */
class CashboxTransfer extends Model
{
    use HasFactory, SoftDeletes;

    protected static function newFactory(): CashboxTransferFactory
    {
        return CashboxTransferFactory::new();
    }

    protected $fillable = [
        'date',
        'from_cashbox_id',
        'to_cashbox_id',
        'amount',
        'currency_id',
        'note',
    ];

    public function fromCashbox(): BelongsTo
    {
        return $this->belongsTo(Cashbox::class, 'from_cashbox_id');
    }

    public function toCashbox(): BelongsTo
    {
        return $this->belongsTo(Cashbox::class, 'to_cashbox_id');
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    protected function casts(): array
    {
        return [
            'date' => 'date:Y-m-d',
        ];
    }
}
