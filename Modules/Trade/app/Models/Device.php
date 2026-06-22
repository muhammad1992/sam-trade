<?php

namespace Modules\Trade\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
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

    /**
     * Barcode asosida model_id (goods jadvalidan) ni aniqlash.
     *
     * Barcode tuzilishi (02XYYZ......):
     * [0-1] "02" - doimiy prefix
     * [2]   X    - faza/amper turi: 1=1-fazali, 3=3-fazali 80A, 4=3-fazali 5A, 9=AJ-102 Концентратор
     * [3-4] YY   - ishlab chiqarilgan yil (25=2025, 26=2026)
     * [5]   Z    - modul turi: 0=PLC, 8=RF, 9=GPRS
     */
    public static function detectModelId(string $barcode): ?int
    {
        if (strlen($barcode) < 6 || ! str_starts_with($barcode, '02')) {
            return null;
        }

        $type = $barcode[2];

        // 3-belgi "9" bo'lsa — AJ-102 Концентратор
        if ($type === '9') {
            return 2;
        }

        $phase = $barcode[2];
        $module = $barcode[5];

        // "{faza}_{modul}" => goods.id
        $map = [
            '1_0' => 1,    // MA110P  — 1-faza PLC
            '1_8' => 36,  // MA110U  — 1-faza RF
            '1_9' => 36,   // MA110U  — 1-faza GPRS
            '3_0' => 11,   // MA309P  — 3-faza 80A PLC
            '3_8' => 11,  // MA309U  — 3-faza 80A RF
            '3_9' => 11,  // MA309U  — 3-faza 80A GPRS
            '4_0' => 20,   // MA310P  — 3-faza 5A PLC
            '4_8' => 20,   // MA310U  — 3-faza 5A RF
            '4_9' => 20,   // MA310U  — 3-faza 5A GPRS
        ];

        return $map[$phase.'_'.$module] ?? null;
    }
}
