<?php

namespace Modules\Trade\Filament\Resources\ModuleReplacementResource\Tables;

use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Modules\Trade\Enums\ModuleTypeEnum;
use Modules\Trade\Models\ModuleReplacement;
use Modules\Trade\Models\ModuleReplacementDevice;

class ModuleReplacementTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('date')
                    ->label('Дата')
                    ->date('d.m.Y')
                    ->sortable(),

                TextColumn::make('warehouse.name')
                    ->label('Склад')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('new_module')
                    ->label('Новый модуль')
                    ->badge()
                    ->formatStateUsing(fn (ModuleTypeEnum $state): string => $state->label()),

                TextColumn::make('devices_count')
                    ->label('Устройств')
                    ->counts('devices')
                    ->badge()
                    ->color('gray'),

                TextColumn::make('packages_count')
                    ->label('Коробок')
                    ->state(fn (ModuleReplacement $record): int => $record->devices
                        ->pluck('device_package_id')
                        ->filter()
                        ->unique()
                        ->count()),

                TextColumn::make('model_changes')
                    ->label('Стандарт → Модифицированный')
                    ->state(fn (ModuleReplacement $record): string => $record->devices
                        ->map(fn (ModuleReplacementDevice $row): string => ($row->fromModel?->name ?? '—').' → '.($row->toModel?->name ?? '—'))
                        ->unique()
                        ->implode(', '))
                    ->wrap(),
            ])
            ->recordActions([
                ViewAction::make(),
            ])
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with([
                'warehouse',
                'devices.fromModel',
                'devices.toModel',
            ]))
            ->defaultSort('date', 'desc');
    }
}
