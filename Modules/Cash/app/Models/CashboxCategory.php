<?php

namespace Modules\Cash\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Cash\Database\Factories\CashboxCategoryFactory;

class CashboxCategory extends Model
{
    use HasFactory;

    protected $fillable = ['name'];

    protected static function newFactory(): CashboxCategoryFactory
    {
        return CashboxCategoryFactory::new();
    }

    public function cashboxes(): HasMany
    {
        return $this->hasMany(Cashbox::class, 'category_id');
    }
}
