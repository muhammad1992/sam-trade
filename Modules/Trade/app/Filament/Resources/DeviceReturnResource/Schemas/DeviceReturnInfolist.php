<?php

namespace Modules\Trade\Filament\Resources\DeviceReturnResource\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\TextSize;

class DeviceReturnInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Возврат')
                    ->schema([
                        TextEntry::make('date')
                            ->label('Дата')
                            ->date('d.m.Y'),

                        TextEntry::make('returner_name')
                            ->label('Кто вернул'),

                        TextEntry::make('is_resellable')
                            ->label('Состояние')
                            ->badge()
                            ->formatStateUsing(fn (bool $state): string => $state ? 'Годен к продаже' : 'Брак')
                            ->color(fn (bool $state): string => $state ? 'success' : 'danger'),

                        TextEntry::make('amount')
                            ->label('Сумма возврата')
                            ->badge()
                            ->color('danger')
                            ->size(TextSize::Large)
                            ->numeric(decimalPlaces: 0, thousandsSeparator: ' ')
                            ->suffix(fn ($record): string => $record->currency ? ' '.$record->currency->name : ''),

                        TextEntry::make('cashbox.name')
                            ->label('Касса')
                            ->placeholder('—'),

                        TextEntry::make('note')
                            ->label('Заметка')
                            ->placeholder('—')
                            ->columnSpanFull(),
                    ])
                    ->columns(3),

                Section::make('Устройства')
                    ->schema([
                        TextEntry::make('devices.barcode')
                            ->label('Штрих-коды')
                            ->badge()
                            ->placeholder('—'),
                    ]),
            ]);
    }
}
