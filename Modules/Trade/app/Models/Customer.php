<?php

namespace Modules\Trade\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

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

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(OrderPayment::class);
    }

    public function debtLedgers(): HasMany
    {
        return $this->hasMany(DebtLedger::class);
    }

    protected function totalDebt(): Attribute
    {
        return Attribute::make(
            get: fn() => $this->orders()
                ->where('payment_status', '!=', 'paid')
                ->sum('remaining_amount')
        );
    }

    protected function currentBalance(): Attribute
    {
        return Attribute::make(
            get: fn() => $this->debtLedgers()
                ->latest('date')
                ->latest('id')
                ->first()
                ?->balance ?? 0
        );
    }

    public function getBalanceByCurrency(int $currencyId): float
    {
        return DebtLedger::getLatestBalance($this->id, $currencyId);
    }
}
