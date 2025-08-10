<?php

namespace Modules\Trade\Enums;

enum OrderStatusesEnum: int
{
    case NEW = 1;
    case PROCESSING = 2;
    case COMPLETED = 3;

    public function label(): string
    {
        return match ($this) {
            self::NEW => 'Новый',
            self::PROCESSING => 'В обработке',
            self::COMPLETED => 'Завершен',
        };
    }

    public function color(): string
    {
        return match ($this) {
//            self::NEW => 'primary',
            self::NEW => 'gray',
            self::PROCESSING => 'warning',
            self::COMPLETED => 'success',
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
