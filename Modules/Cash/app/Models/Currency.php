<?php

namespace Modules\Cash\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;

/**
 * @mixin IdeHelperCurrency
 */
class Currency extends Model
{
    public $table = 'currencies';

    public const UZS_ID = 1;
    public const USD_ID = 2;

    public $fillable = [
        'name',
        'code'
    ];

    protected $casts = [
        'name' => 'string',
        'code' => 'string'
    ];

    public function currencyRates(): HasMany
    {
        return $this->hasMany(CurrencyRate::class, 'currency_id');
    }
}
