<?php

namespace Modules\Trade\Filament\Resources\DeviceReturnResource\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Trade\Models\DeviceReturn;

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

                TextColumn::make('payments_sum_amount')
                    ->label('Возвращено')
                    ->sum('payments', 'amount')
                    ->numeric(decimalPlaces: 0, thousandsSeparator: ' ')
                    ->placeholder('0'),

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
                EditAction::make()
                    // Barcode'larni formaga oldindan to'ldiramiz (товар preview uchun).
                    ->mutateRecordDataUsing(function (array $data, DeviceReturn $record): array {
                        $data['barcodes'] = $record->devices()->pluck('barcode')->all();

                        return $data;
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('date', 'desc');
    }
}
