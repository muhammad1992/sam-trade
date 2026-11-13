<?php

namespace Modules\Trade\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Trade\Services\CustomerService;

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
        'inn',
        'address',
        'note',
        'status',
    ];

    protected $casts = [
        'inn' => 'array',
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

    /**
     * Total debt attribute - deprecated, use CustomerService::getTotalDebt() instead
     *
     * @deprecated Use CustomerService::getTotalDebt()
     */
    protected function totalDebt(): Attribute
    {
        return Attribute::make(
            get: function () {
                // Backward compatibility uchun saqlanmoqda
                // Yangi kodda CustomerService::getTotalDebt() ishlatilsin
                return app(CustomerService::class)->getTotalDebt($this);
            }
        );
    }
}
