<?php

namespace Modules\Cash\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Cash\Database\Factories\ExpenseCategoryFactory;

/**
 * @mixin IdeHelperExpenseCategory
 */
class ExpenseCategory extends Model
{
    use HasFactory;

    protected static function newFactory(): ExpenseCategoryFactory
    {
        return ExpenseCategoryFactory::new();
    }

    protected $fillable = [
        'name',
    ];
}
