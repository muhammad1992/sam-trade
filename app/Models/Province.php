<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @mixin IdeHelperProvince
 */
class Province extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'status',
    ];

    public function regions()
    {
        return $this->hasMany(Region::class);
    }
}
