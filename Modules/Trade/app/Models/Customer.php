<?php

namespace Modules\Trade\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @mixin IdeHelperCustomer
 */
class Customer extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'phone',
        'email',
        'address',
        'note',
        'status',
    ];

    protected $casts = [
        'status' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function getTotalDebtAttribute()
    {
        return $this->sales()
            ->where('payment_status', '!=', 'paid')
            ->sum('remaining_amount');
    }

    public function getCurrentBalanceAttribute()
    {
        return $this->debtLedgers()
            ->latest()
            ->first()
            ->balance ?? 0;
    }
}
