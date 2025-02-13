<?php

namespace Modules\Repair\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Repair\Database\Factories\GostPaymentFactory;

/**
 * @mixin IdeHelperGostPayment
 */
class GostPayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'device_type_id',
        'amount',
    ];

    protected static function newFactory(): GostPaymentFactory
    {
        return GostPaymentFactory::new();
    }

    public function deviceType(): BelongsTo
    {
        return $this->belongsTo(DeviceType::class);
    }
}
