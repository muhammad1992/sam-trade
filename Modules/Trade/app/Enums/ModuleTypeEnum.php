<?php

namespace Modules\Trade\Enums;

enum ModuleTypeEnum: string
{
    case PLC = '0';
    case RF = '8';
    case GPRS = '9';

    public function label(): string
    {
        return match ($this) {
            self::PLC => 'PLC',
            self::RF => 'RF',
            self::GPRS => 'GPRS',
        };
    }

    public static function fromName(string $name): self
    {
        return match ($name) {
            'PLC' => self::PLC,
            'RF' => self::RF,
            'GPRS' => self::GPRS,
            default => throw new \ValueError('Неизвестный модуль: '.$name),
        };
    }
}
