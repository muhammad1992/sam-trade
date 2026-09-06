<?php

namespace Modules\Trade\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Inventory\Models\Receipt;
use Modules\Repair\Database\Factories\DeviceFactory;
use Modules\Trade\Enums\DeviceStatusEnum;

/**
 * @mixin IdeHelperDevice
 */
class Device extends Model
{
    use HasFactory;

    protected static function newFactory(): DeviceFactory
    {
        return DeviceFactory::new();
    }

    protected $fillable = [
        'factory_number',
        'model_id',
        'device_package_id',
        'barcode',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'status' => DeviceStatusEnum::class,
        ];
    }

    public function model(): BelongsTo
    {
        return $this->belongsTo(Good::class, 'model_id');
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(DevicePackage::class, 'device_package_id');
    }

    public function receipts(): BelongsToMany
    {
        return $this->belongsToMany(Receipt::class, 'receipt_devices')->withTimestamps();
    }

    public function moduleReplacements(): HasMany
    {
        return $this->hasMany(ModuleReplacementDevice::class);
    }

    /**
     * Qurilma kelgan oxirgi приход (bo'lmasa null).
     */
    public function latestReceipt(): ?Receipt
    {
        return $this->receipts()->latest('date')->first();
    }

    /**
     * Qurilma bog'langan buyurtma qatorlari (faqat aktiv — soft-delete qilinmagan).
     * Buyurtma o'chirilganda OrderItem ham soft-delete qilingani uchun bu yerda
     * faqat joriy (Reserved/Sold) sotuvga tegishli qator qoladi.
     */
    public function orderItems(): BelongsToMany
    {
        return $this->belongsToMany(OrderItem::class, 'order_item_devices')->withTimestamps();
    }

    /**
     * Qurilma sotilgan/band qilingan joriy buyurtma (bo'lmasa null).
     */
    public function saleOrder(): ?Order
    {
        $order = $this->orderItems->first()?->order;

        return $order && ! $order->trashed() ? $order : null;
    }
}
