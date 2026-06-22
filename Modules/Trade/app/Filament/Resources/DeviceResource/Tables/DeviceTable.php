<?php

namespace Modules\Trade\Filament\Resources\DeviceResource\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Filament\Resources\OrderResource\OrderResource;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\DevicePackage;

class DeviceTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('orderItems.order.customer'))
            ->columns([
                TextColumn::make('barcode')
                    ->label('Штрих-код')
                    ->searchable()
                    ->sortable()
                    ->copyable(),

                TextColumn::make('factory_number')
                    ->label('Заводской номер')
                    ->searchable()
                    ->sortable()
                    ->toggleable()
                    ->toggledHiddenByDefault(),

                TextColumn::make('model.name')
                    ->label('Товар')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('package.barcode')
                    ->label('Коробка')
                    ->searchable()
                    ->sortable()
                    ->placeholder('—'),

                TextColumn::make('package.container_number')
                    ->label('Контейнер')
                    ->searchable()
                    ->sortable()
                    ->placeholder('—'),

                TextColumn::make('status')
                    ->label('Статус')
                    ->badge()
                    ->formatStateUsing(fn (DeviceStatusEnum $state) => $state->label())
                    ->color(fn (DeviceStatusEnum $state) => $state->color())
                    ->sortable(),

                TextColumn::make('sale')
                    ->label('Продажа')
                    ->state(function (Device $record): ?string {
                        $order = $record->saleOrder();

                        if ($order === null) {
                            return null;
                        }

                        $customer = $order->customer?->name ?? 'Без клиента';

                        return $customer.' · '.$order->date->format('d.m.Y');
                    })
                    ->url(function (Device $record): ?string {
                        $order = $record->saleOrder();

                        return $order !== null
                            ? OrderResource::getUrl('view', ['record' => $order])
                            : null;
                    })
                    ->openUrlInNewTab()
                    ->color('primary')
                    ->icon('heroicon-m-arrow-top-right-on-square')
                    ->iconPosition('after')
                    ->placeholder('—'),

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
                    ->relationship('model', 'name')
                    ->searchable()
                    ->preload(),

                SelectFilter::make('status')
                    ->label('Статус')
                    ->options(DeviceStatusEnum::getAllAsOptions()),

                SelectFilter::make('container_number')
                    ->label('Контейнер')
                    ->options(fn () => DevicePackage::query()
                        ->whereNotNull('container_number')
                        ->distinct()
                        ->pluck('container_number', 'container_number')
                        ->toArray())
                    ->query(fn ($query, array $data) => $data['value']
                        ? $query->whereHas('package', fn ($q) => $q->where('container_number', $data['value']))
                        : $query)
                    ->searchable()
                    ->preload(),

                SelectFilter::make('device_package_id')
                    ->label('Коробка')
                    ->relationship('package', 'barcode')
                    ->searchable()
                    ->preload(),

                TernaryFilter::make('has_package')
                    ->label('Коробка есть')
                    ->queries(
                        true: fn ($query) => $query->whereNotNull('device_package_id'),
                        false: fn ($query) => $query->whereNull('device_package_id'),
                    ),
            ], FiltersLayout::AboveContent)
            ->deferFilters(false)
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
