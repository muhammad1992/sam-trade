<?php

namespace Modules\Trade\Filament\Resources\DevicePackageResource\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class DevicePackageTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('barcode')
                    ->label('Штрих-код')
                    ->searchable()
                    ->sortable()
                    ->copyable(),

                TextColumn::make('good.name')
                    ->label('Товар')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('devices_count')
                    ->label('Кол-во устройств')
                    ->counts('devices')
                    ->alignCenter()
                    ->sortable(),

                TextColumn::make('note')
                    ->label('Заметка')
                    ->limit(30)
                    ->toggleable()
                    ->toggledHiddenByDefault(),

                TextColumn::make('created_at')
                    ->label('Дата создания')
                    ->dateTime('d.m.Y H:i')
                    ->sortable()
                    ->toggleable()
                    ->toggledHiddenByDefault(),
            ])
            ->filters([
                SelectFilter::make('model_id')
                    ->label('Товар')
                    ->relationship('good', 'name')
                    ->searchable()
                    ->preload(),
            ], FiltersLayout::AboveContentCollapsible)
            ->deferFilters(false)
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
