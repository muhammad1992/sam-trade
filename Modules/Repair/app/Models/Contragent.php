<?php

namespace Modules\Repair\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Repair\Database\Factories\ContragentFactory;

/**
 * @mixin IdeHelperContragent
 */
class Contragent extends Model
{
    use HasFactory;

    protected static function newFactory(): ContragentFactory
    {
        return ContragentFactory::new();
    }

    protected $fillable = [
        'name',
        'phone',
        'address',
    ];
}
