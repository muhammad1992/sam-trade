<?php

namespace Modules\Cash\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Cash\Database\Factories\CashboxFactory;

/**
 * @mixin IdeHelperCashbox
 */
class Cashbox extends Model
{
    use HasFactory;

    const int DEFAULT_ID = 1;

     protected static function newFactory(): CashboxFactory
     {
          return CashboxFactory::new();
     }

    protected $fillable = [
        'name',
    ];
}
