<?php

namespace Modules\Repair\Enums;

enum RepairStatusesEnum: int
{
//    case FIXABLE = 1;
    case UNFIXABLE = 2;
    case FIXED = 3;
    case CHECKED = 4;
//    case RETURN = 5;

    // extra helper to allow for greater customization of displayed values, without disclosing the name/value data directly
    public function label(): string
    {
        return match ($this) {
//            static::FIXABLE => 'Исправляемо',
            static::UNFIXABLE => 'Не исправимо',
            static::FIXED => 'Исправлено',
            static::CHECKED => 'Проверено',
//            static::RETURN => 'Возврат',
        };
    }

    public static function getAllAsOptions(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }
        return $options;
    }

    //get values as array
    public static function getValues(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[] = $case->value;
        }
        return $options;
    }
}
