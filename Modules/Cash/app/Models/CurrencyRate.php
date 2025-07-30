<?php

namespace Modules\Cash\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Cash\Database\Factories\CurrencyRateFactory;

/**
 * @mixin IdeHelperCurrencyRate
 */
class CurrencyRate extends Model
{
    use HasFactory;

    protected static function newFactory(): CurrencyRateFactory
    {
        return CurrencyRateFactory::new();
    }

    public $table = 'currency_rates';

    public $fillable = [
        'currency_id',
        'date',
        'rate'
    ];

    protected $casts = [
        'date' => 'date:Y-m-d',
        'rate' => 'decimal:2'
    ];

    public static array $rules = [
        'currency_id' => 'required',
        'date' => 'required',
        'rate' => 'required|numeric',
        'created_at' => 'nullable',
        'updated_at' => 'nullable'
    ];

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class, 'currency_id');
    }

    //get rate by currency id and date
    public static function getRate($date, $currency_id = null)
    {
        if ($currency_id === null)
            $currency_id = Currency::USD_ID;

        $rate = CurrencyRate::where('currency_id', $currency_id)
            ->where('date', '<=', $date)
            ->orderBy('date', 'desc')
            ->limit(1)
            ->value('rate');
        return $rate;
    }
}
