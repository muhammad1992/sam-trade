<?php

namespace Modules\Trade\Enums;

enum DeviceStatusEnum: int
{
    case Pending = 0;
    case InStock = 1;
    case Reserved = 2;
    case Sold = 3;
    case Defective = 4;
    case Returned = 5;
    case WrittenOff = 6;

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Ожидается',
            self::InStock => 'На складе',
            self::Reserved => 'Зарезервирован',
            self::Sold => 'Продано',
            self::Defective => 'Брак',
            self::Returned => 'Возвращён на завод',
            self::WrittenOff => 'Списан',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'info',
            self::InStock => 'success',
            self::Reserved => 'warning',
            self::Sold => 'gray',
            self::Defective => 'danger',
            self::Returned => 'warning',
            self::WrittenOff => 'gray',
        };
    }

    public function canBeWrittenOff(): bool
    {
        return in_array($this, [self::InStock, self::Defective], true);
    }

    public static function getAllAsOptions(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }

    public static function getAllColors(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->color();
        }

        return $options;
    }

    public static function getValues(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[] = $case->value;
        }

        return $options;
    }
}
