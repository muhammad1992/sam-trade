<?php

namespace Modules\Trade\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Good extends Model
{
    use HasFactory;

    public $table = 'goods';

    protected $fillable = [
        'name',
        'sort_order',
        'status',
        'cost',
        'price'
    ];

    protected $casts = [
        'cost' => 'decimal:2',
        'price' => 'decimal:2',
        'sort_order' => 'integer'
    ];
}
