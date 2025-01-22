<?php

namespace Modules\Cash\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Cash\database\factories\CashboxFactory;

class Cashbox extends Model
{
    use HasFactory;

     protected static function newFactory(): CashboxFactory
     {
          return CashboxFactory::new();
     }

    protected $fillable = [
        'name',
    ];
}
