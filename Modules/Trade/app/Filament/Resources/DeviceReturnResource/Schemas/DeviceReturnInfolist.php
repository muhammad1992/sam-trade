<?php

namespace Modules\Trade\Filament\Resources\DeviceReturnResource\Schemas;

use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DeviceReturnInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Возврат')
                    ->columns(3)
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

                        TextEntry::make('note')
                            ->label('Заметка')
                            ->placeholder('—')
                            ->columnSpanFull(),
                    ]),

                Section::make('Возврат денег')
                    ->schema([
                        RepeatableEntry::make('payments')
                            ->label('')
                            ->columns(4)
                            ->schema([
                                TextEntry::make('amount')
                                    ->label('Сумма')
                                    ->numeric(decimalPlaces: 0, thousandsSeparator: ' '),

                                TextEntry::make('currency.name')
                                    ->label('Валюта'),

                                TextEntry::make('cashbox.name')
                                    ->label('Касса'),

                                TextEntry::make('date')
                                    ->label('Дата')
                                    ->date('d.m.Y'),
                            ]),
                    ]),

                Section::make('Устройства')
                    ->schema([
                        RepeatableEntry::make('devices')
                            ->label('')
                            ->columns(2)
                            ->schema([
                                TextEntry::make('barcode')
                                    ->label('Штрих-код')
                                    ->badge(),

                                TextEntry::make('model.name')
                                    ->label('Товар')
                                    ->placeholder('—'),
                            ]),
                    ]),
            ]);
    }
}
