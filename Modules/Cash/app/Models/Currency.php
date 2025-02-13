<?php

namespace Modules\Cash\Models;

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

    public function currencyRates(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\Modules\Cash\Models\CurrencyRate::class, 'currency_id');
    }
}
