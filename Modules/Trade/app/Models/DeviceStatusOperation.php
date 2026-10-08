<?php

namespace Modules\Trade\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Modules\Trade\Database\Factories\DeviceStatusOperationFactory;

class DeviceStatusOperation extends Model
{
    use HasFactory;

    protected $fillable = ['device_id', 'operation_type', 'source_type', 'source_id', 'operation_key', 'previous_operation_id', 'actor_id', 'before_state', 'after_state', 'cancelled_at', 'cancelled_by', 'cancellation_reason'];

    protected static function newFactory(): DeviceStatusOperationFactory
    {
        return DeviceStatusOperationFactory::new();
    }

    protected function casts(): array
    {
        return ['before_state' => 'array', 'after_state' => 'array', 'cancelled_at' => 'datetime'];
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    public function source(): MorphTo
    {
        return $this->morphTo();
    }

    public function previousOperation(): BelongsTo
    {
        return $this->belongsTo(self::class, 'previous_operation_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }
}
