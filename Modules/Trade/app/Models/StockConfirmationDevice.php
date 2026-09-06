<?php

namespace Modules\Trade\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Trade\Database\Factories\StockConfirmationDeviceFactory;

class StockConfirmationDevice extends Model
{
    use HasFactory;

    protected $fillable = ['stock_confirmation_id', 'device_id', 'device_status_operation_id', 'snapshot'];

    protected static function newFactory(): StockConfirmationDeviceFactory
    {
        return StockConfirmationDeviceFactory::new();
    }

    protected function casts(): array
    {
        return ['snapshot' => 'array'];
    }

    public function confirmation(): BelongsTo
    {
        return $this->belongsTo(StockConfirmation::class, 'stock_confirmation_id');
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    public function operation(): BelongsTo
    {
        return $this->belongsTo(DeviceStatusOperation::class, 'device_status_operation_id');
    }
}
