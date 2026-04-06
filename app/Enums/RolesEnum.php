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
    case STOREKEEPER = 'storekeeper';

    // extra helper to allow for greater customization of displayed values, without disclosing the name/value data directly
    public function label(): string
    {
        return match ($this) {
            self::ADMIN => 'Админ',
            self::DIRECTOR => 'Директор',
            self::OPERATOR => 'Оператор',
            self::REPAIRMAN => 'Ремонтник',
            self::CERTIFIER => 'Сертификатор',
            self::SELLER => 'Продавец',
            self::STOREKEEPER => 'Складщик',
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
