<?php

namespace Modules\Inventory\Models;

use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\Currency;
use Modules\Inventory\database\factories\SalePaymentFactory;
use Modules\Inventory\Observers\SalePaymentObserver;

#[ObservedBy([SalePaymentObserver::class])]
/**
 * @mixin IdeHelperSalePayment
 */
class SalePayment extends Model
{
    use HasFactory;
    use SoftDeletes;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'sale_id',
        'date',
        'currency_id',
        'amount',
        'cashbox_id',
        'amount_uzs',
    ];

    protected $casts = [
        'amount_uzs' => 'float',
        'date' => 'date:Y-m-d',
    ];

    protected static function newFactory(): SalePaymentFactory
    {
        return SalePaymentFactory::new();
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class, 'sale_id');
    }

    public function cashbox(): BelongsTo
    {
        return $this->belongsTo(Cashbox::class, 'cashbox_id');
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }
}
