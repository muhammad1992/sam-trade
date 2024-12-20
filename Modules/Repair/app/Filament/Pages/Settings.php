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
        return 'Settings';
    }

    public static function getNavigationLabel(): string
    {
        return 'Settings';
    }

    public function schema(): array|Closure
    {
        return [
            Tabs::make('Settings')
                ->schema([
                    Tabs\Tab::make('Asosiy')
                        ->schema([

                            TextInput::make('gost_standart')
                                ->required(),

//                            TextInput::make('diagnostika')
//                                ->required(),
                        ]),
                ]),
        ];
    }
}
