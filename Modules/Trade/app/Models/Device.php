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
use Modules\Trade\Enums\ModuleTypeEnum;

/**
 * @mixin IdeHelperDevice
 */
class Device extends Model
{
    use HasFactory;

    /** @var array<string, list<int>> "{faza}_{modul}" => [Стандарт, Модифицированный?] */
    private const array MODEL_MAP = [
        '1_0' => [1, 41],  // 1-fazali PLC: 12 va 10 dona/korobka
        '1_8' => [42],     // 1-fazali RF
        '1_9' => [36],     // 1-fazali GPRS
        '3_0' => [11, 46], // 3-fazali 80A PLC: 6 va 5 dona/korobka
        '3_8' => [45],     // 3-fazali 80A RF
        '3_9' => [44],     // 3-fazali 80A GPRS
        '4_0' => [39],     // 3-fazali 5A PLC
        '4_8' => [20, 43], // 3-fazali 5A RF: 6 va 5 dona/korobka
        '4_9' => [40],     // 3-fazali 5A GPRS
    ];

    private const int CONCENTRATOR_MODEL_ID = 2;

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
        $phase = self::detectPhase($barcode);

        if ($phase === null) {
            return null;
        }

        // 3-belgi "9" bo'lsa — AJ-102 Концентратор
        if ($phase === '9') {
            return self::CONCENTRATOR_MODEL_ID;
        }

        return self::MODEL_MAP[$phase.'_'.$barcode[5]][0] ?? null;
    }

    public static function detectPhase(string $barcode): ?string
    {
        if (strlen($barcode) < 6 || ! str_starts_with($barcode, '02')) {
            return null;
        }

        return $barcode[2];
    }

    public static function resolveModifiedModelId(string $barcode, ModuleTypeEnum $module): ?int
    {
        $phase = self::detectPhase($barcode);

        if ($phase === null) {
            return null;
        }

        $models = self::MODEL_MAP[$phase.'_'.$module->value] ?? [];

        return $models[1] ?? $models[0] ?? null;
    }

    public static function moduleOfModel(int $modelId): ?ModuleTypeEnum
    {
        foreach (self::MODEL_MAP as $key => $models) {
            if (! in_array($modelId, $models, true)) {
                continue;
            }

            return ModuleTypeEnum::tryFrom(substr($key, -1));
        }

        return null;
    }
}
