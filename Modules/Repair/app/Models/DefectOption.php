<?php

namespace Modules\Repair\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Repair\Database\Factories\DefectOptionFactory;

/**
 * @mixin IdeHelperDefectOption
 */
class DefectOption extends Model
{
    use HasFactory;

    protected static function newFactory(): DefectOptionFactory
    {
        return DefectOptionFactory::new();
    }

    protected $fillable = [
        'name',
    ];
}
