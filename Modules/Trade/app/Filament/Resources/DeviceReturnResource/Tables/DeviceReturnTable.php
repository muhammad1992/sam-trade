<?php

namespace Modules\Trade\Filament\Resources\DeviceReturnResource\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DeviceReturnTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('date')
                    ->label('Дата')
                    ->date('d.m.Y')
                    ->sortable(),

                TextColumn::make('returner_name')
                    ->label('Кто вернул')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('devices_count')
                    ->label('Устройств')
                    ->counts('devices')
                    ->badge()
                    ->color('gray'),

                TextColumn::make('amount')
                    ->label('Сумма возврата')
                    ->numeric(decimalPlaces: 0, thousandsSeparator: ' ')
                    ->suffix(fn ($record): string => $record->currency ? ' '.$record->currency->name : '')
                    ->sortable(),

                IconColumn::make('is_resellable')
                    ->label('Годен')
                    ->boolean(),

                TextColumn::make('note')
                    ->label('Заметка')
                    ->limit(40)
                    ->placeholder('—')
                    ->toggleable(),

                TextColumn::make('created_at')
                    ->label('Создан')
                    ->dateTime('d.m.Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->recordActions([
                ViewAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('date', 'desc');
    }
}
