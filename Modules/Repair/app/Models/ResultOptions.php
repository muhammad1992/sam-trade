<?php

namespace Modules\Repair\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
// use Modules\Repair\Database\Factories\ResultOptionsFactory;

class ResultOptions extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'name'
    ];

    // protected static function newFactory(): ResultOptionsFactory
    // {
    //     // return ResultOptionsFactory::new();
    // }
}
