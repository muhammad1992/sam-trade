<?php

namespace Modules\Trade\Models;

use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Trade\Observers\DeviceReturnObserver;

#[ObservedBy([DeviceReturnObserver::class])]
class DeviceReturn extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'date',
        'returner_name',
        'is_resellable',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date:Y-m-d',
            'is_resellable' => 'boolean',
        ];
    }

    public function devices(): BelongsToMany
    {
        return $this->belongsToMany(Device::class, 'device_return_devices')->withTimestamps();
    }

    public function payments(): HasMany
    {
        return $this->hasMany(DeviceReturnPayment::class);
    }

    /**
     * Qaytarilgan umumiy pul (barcha to'lovlar yig'indisi).
     */
    protected function totalAmount(): Attribute
    {
        return Attribute::get(fn (): float => (float) $this->payments->sum('amount'));
    }
}
