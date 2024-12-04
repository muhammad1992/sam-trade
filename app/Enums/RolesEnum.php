<?php

namespace App\Enums;

enum RolesEnum: string
{
    case ADMIN = 'admin';
    case OPERATOR = 'operator';
    case SELLER = 'seller';
    case DIRECTOR = 'director';
    case CONTRACT_CREATOR = 'contract-creator';

    // extra helper to allow for greater customization of displayed values, without disclosing the name/value data directly
    public function label(): string
    {
        return match ($this) {
            static::ADMIN => 'Админ',
            static::OPERATOR => 'Оператор',
            static::SELLER => 'Продавец',
            static::DIRECTOR => 'Дирестор',
            static::CONTRACT_CREATOR => 'Создатель договора',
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
