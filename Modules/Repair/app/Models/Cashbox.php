<?php

namespace Modules\Repair\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
// use Modules\Repair\Database\Factories\CashboxFactory;

class Cashbox extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'name'
    ];

    // protected static function newFactory(): CashboxFactory
    // {
    //     // return CashboxFactory::new();
    // }
}
