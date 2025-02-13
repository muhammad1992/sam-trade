<?php

namespace Modules\Cash\Models;

use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Cash\Database\Factories\ExpenseFactory;
use Modules\Cash\Observers\ExpenseObserver;
use Modules\Repair\Models\Cashbox;

#[ObservedBy([ExpenseObserver::class])]
/**
 * @mixin IdeHelperExpense
 */
class Expense extends Model
{
    use HasFactory, SoftDeletes;

    protected static function newFactory(): ExpenseFactory
    {
        return ExpenseFactory::new();
    }

    protected $fillable = [
        'date',
        'category_id',
        'cashbox_id',
        'amount',
        'currency_id',
        'note',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class, 'category_id');
    }

    public function cashbox(): BelongsTo
    {
        return $this->belongsTo(Cashbox::class);
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    protected function casts(): array
    {
        return [
            'date' => 'date:Y-m-d',
        ];
    }
}
