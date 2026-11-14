<?php

namespace Modules\Trade\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Cash\Models\Currency;

/**
 * @mixin IdeHelperGood
 */
class Good extends Model
{
    use HasFactory;

    public $table = 'goods';

    protected $fillable = [
        'name',
        'description',
        'category_id',
        'sort_order',
        'units_per_package',
        'min_stock',
        'status',
        'cost',
        'price',
        'currency_id',
    ];

    protected $casts = [
        'cost' => 'decimal:2',
        'price' => 'decimal:2',
        'sort_order' => 'integer',
        'units_per_package' => 'integer',
        'min_stock' => 'integer',
    ];

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(GoodCategory::class, 'category_id');
    }

    /**
     * Miqdorni "коробка + штук" ko'rinishida rus tilida formatlaydi.
     * Masalan: units_per_package=6, amount=20 -> "3 коробки + 2 шт".
     * units_per_package bo'sh bo'lsa -> "20 шт".
     */
    public static function formatPackageBreakdown(int|float|null $amount, ?int $unitsPerPackage): string
    {
        // amount decimal(12,2) — 2 kasrgacha yaxlitlaymiz, JS mirror bilan bir xil bo'lishi uchun
        $amount = round((float) ($amount ?? 0), 2);

        if ($unitsPerPackage === null || $unitsPerPackage < 1) {
            return self::formatUnitsQuantity($amount).' шт';
        }

        $boxes = (int) floor($amount / $unitsPerPackage);
        $remainder = round($amount - ($boxes * $unitsPerPackage), 2);

        $parts = [];

        if ($boxes > 0) {
            $parts[] = $boxes.' '.self::pluralizeBox($boxes);
        }

        if ($remainder > 0 || $boxes === 0) {
            $parts[] = self::formatUnitsQuantity($remainder).' шт';
        }

        return implode(' + ', $parts);
    }

    private static function pluralizeBox(int $count): string
    {
        $mod10 = $count % 10;
        $mod100 = $count % 100;

        if ($mod10 === 1 && $mod100 !== 11) {
            return 'коробка';
        }

        if ($mod10 >= 2 && $mod10 <= 4 && ($mod100 < 12 || $mod100 > 14)) {
            return 'коробки';
        }

        return 'коробок';
    }

    private static function formatUnitsQuantity(float $amount): string
    {
        if (floor($amount) === $amount) {
            return (string) (int) $amount;
        }

        return rtrim(rtrim(number_format($amount, 2, '.', ''), '0'), '.');
    }
}
