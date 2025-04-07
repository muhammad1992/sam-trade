<?php

namespace Modules\Trade\Models;

use IbrahimBougaoua\FilamentSortOrder\Traits\SortOrder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Good extends Model
{
    use HasFactory;
    use SortOrder;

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
