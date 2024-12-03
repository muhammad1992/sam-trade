<?php

namespace App\Enums;

enum RolesEnum: string
{
    case ADMIN = 'admin';
    case DIRECTOR = 'director';
    case OPERATOR = 'operator';
    case REPAIRMAN = 'repairman';
    case CERTIFIER = 'certifier';
    case SELLER = 'seller';

    // extra helper to allow for greater customization of displayed values, without disclosing the name/value data directly
    public function label(): string
    {
        return match ($this) {
            static::ADMIN => 'Админ',
            static::DIRECTOR => 'Директор',
            static::OPERATOR => 'Оператор',
            static::REPAIRMAN => 'Ремонтник',
            static::CERTIFIER => 'Сертификатор',

            static::SELLER => 'Продавец',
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
}
