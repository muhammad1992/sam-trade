<?php

namespace Modules\Cash\Models;

use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Cash\Database\Factories\CurrencyExchangeFactory;
use Modules\Cash\Observers\CurrencyExchangeObserver;
use Modules\Repair\Models\Cashbox;

#[ObservedBy([CurrencyExchangeObserver::class])]
/**
 * @mixin IdeHelperCurrencyExchange
 */
class CurrencyExchange extends Model
{
    use HasFactory, SoftDeletes;

    protected static function newFactory(): CurrencyExchangeFactory
    {
        return CurrencyExchangeFactory::new();
    }

    protected $fillable = [
        'date',
        'to_amount',
        'from_amount',
        'from_currency_id',
        'to_currency_id',
        'cashbox_id',
        'note',
    ];

    public function fromCurrency(): BelongsTo
    {
        return $this->belongsTo(Currency::class, 'from_currency_id');
    }

    public function toCurrency(): BelongsTo
    {
        return $this->belongsTo(Currency::class, 'to_currency_id');
    }

    public function cashbox(): BelongsTo
    {
        return $this->belongsTo(Cashbox::class);
    }

    protected function casts(): array
    {
        return [
            'date' => 'date:Y-m-d',
        ];
    }
}
