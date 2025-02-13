<?php

namespace Modules\Repair\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @mixin IdeHelperSettings
 */
class Settings extends Model
{
    use HasFactory;

    protected $fillable = [
        'key',
        'value'
    ];
}
