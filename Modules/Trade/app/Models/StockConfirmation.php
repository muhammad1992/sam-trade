<?php

namespace Modules\Trade\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Modules\Trade\Database\Factories\StockConfirmationFactory;

class StockConfirmation extends Model
{
    use HasFactory;

    protected $fillable = ['request_key', 'payload_hash', 'device_package_id', 'created_by', 'confirmed_at', 'note', 'cancelled_at', 'cancelled_by', 'cancellation_reason', 'result'];

    protected static function newFactory(): StockConfirmationFactory
    {
        return StockConfirmationFactory::new();
    }

    protected function casts(): array
    {
        return ['result' => 'array', 'confirmed_at' => 'datetime', 'cancelled_at' => 'datetime'];
    }

    public function devices(): HasMany
    {
        return $this->hasMany(StockConfirmationDevice::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(DevicePackage::class, 'device_package_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function statusOperations(): MorphMany
    {
        return $this->morphMany(DeviceStatusOperation::class, 'source');
    }
}
