<?php

namespace Modules\Repair\Filament\Pages;

use Closure;
use Filament\Forms\Components\Tabs;
use Filament\Forms\Components\TextInput;
use Outerweb\FilamentSettings\Filament\Pages\Settings as BaseSettings;

class Settings extends BaseSettings
{
    public function getTitle(): string
    {
        return 'Настройки';
    }

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()->hasRole('director');
    }

    public static function getNavigationLabel(): string
    {
        return 'Настройки';
    }

    public function schema(): array|Closure
    {
        return [
            Tabs::make('Настройки')
                ->schema([
                    Tabs\Tab::make('Основной')
                        ->schema([

                            TextInput::make('gost_standart')
                                ->label('Гост стандарт')
                                ->required(),

//                            TextInput::make('diagnostika')
//                                ->required(),
                        ]),
                ]),
        ];
    }
}
