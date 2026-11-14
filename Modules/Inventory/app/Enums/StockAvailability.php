<?php

namespace Modules\Inventory\Enums;

enum StockAvailability: string
{
    case InStock = 'in_stock';
    case Low = 'low';
    case Out = 'out';

    public static function for(float $amount, ?int $minStock): self
    {
        return match (true) {
            $amount <= 0 => self::Out,
            $minStock !== null && $amount <= $minStock => self::Low,
            default => self::InStock,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::InStock => 'В наличии',
            self::Low => 'Заканчивается',
            self::Out => 'Нет в наличии',
        };
    }
}
