<?php

namespace Modules\Trade\Filament\Resources\OrderResource\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\Summarizers\Summarizer;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Modules\Cash\Models\Currency;
use Modules\Inventory\Models\Warehouse;
use Modules\Trade\Enums\OrderStatusesEnum;
use Modules\Trade\Models\Order;

class OrderTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('date')
                    ->label('Дата')
                    ->date()
                    ->sortable(),

                TextColumn::make('customer.name')
                    ->label('Клиент')
                    ->searchable()
                    ->sortable(),

//                TextColumn::make('items_sum_amount')
//                    ->label('Количество товаров')
//                    ->sum('items', 'amount'),

                TextColumn::make('summa')
                    ->label('Сумма')
                    ->alignRight()
                    ->summarize([
                        Summarizer::make('summa_uzs_sum')
                            ->label('UZS')
                            ->hidden(fn($livewire) => $livewire->tableFilters['currency_id']['value'] == Currency::USD_ID)
                            ->using(function ($query) {
                                return \Modules\Trade\Models\OrderItem::query()
                                    ->whereIn('order_id', $query->where('currency_id', Currency::UZS_ID)->pluck('id'))
                                    ->get()
                                    ->sum(fn($item) => $item->amount * $item->price);
                            })->numeric(),
                        Summarizer::make('summa_usd_sum')
                            ->label('USD')
                            ->hidden(fn($livewire) => $livewire->tableFilters['currency_id']['value'] == Currency::UZS_ID)
                            ->using(function ($query) {
                                return \Modules\Trade\Models\OrderItem::query()
                                    ->whereIn('order_id', $query->where('currency_id', Currency::USD_ID)->pluck('id'))
                                    ->get()
                                    ->sum(fn($item) => $item->amount * $item->price);
                            })->numeric(),
                    ])
                    ->suffix(fn(Order $record) => $record->currency_id ? " {$record->currency->name}" : '')
                    ->numeric(),

                TextColumn::make('paid')
                    ->label('Оплачено')
                    ->alignRight()
                    ->summarize([
                        Summarizer::make('paid_uzs_sum')
                            ->label('UZS')
                            ->visible(fn($livewire) => $livewire->tableFilters['currency_id']['value'] == Currency::UZS_ID)
                            ->using(function ($query) {
                                return \Modules\Trade\Models\OrderPayment::query()
                                    ->whereIn('order_id', $query->pluck('id'))
                                    ->where('currency_id', Currency::UZS_ID)
                                    ->sum('amount');
                            })->numeric(),
                        Summarizer::make('paid_usd_sum')
                            ->label('USD')
                            ->visible(fn($livewire) => $livewire->tableFilters['currency_id']['value'] == Currency::USD_ID)
                            ->using(function ($query) {
                                return \Modules\Trade\Models\OrderPayment::query()
                                    ->whereIn('order_id', $query->pluck('id'))
                                    ->where('currency_id', Currency::USD_ID)
                                    ->sum('amount');
                            })->numeric(),
                    ])
                    ->suffix(fn(Order $record) => $record->currency_id ? " {$record->currency->name}" : '')
                    ->numeric(),

                TextColumn::make('debt')
                    ->label('Долг')
                    ->alignRight()
                    ->suffix(fn(Order $record) => $record->currency_id ? " {$record->currency->name}" : '')
                    ->sortable()
                    ->summarize([
                        Summarizer::make('debt_uzs_sum')
                            ->label('UZS')
                            ->hidden(fn($livewire) => $livewire->tableFilters['currency_id']['value'] == Currency::USD_ID)
                            ->using(function ($query) {
                                return $query->where('currency_id', Currency::UZS_ID)->sum('debt');
                            })->numeric(),
                        Summarizer::make('debt_usd_sum')
                            ->label('USD')
                            ->hidden(fn($livewire) => $livewire->tableFilters['currency_id']['value'] == Currency::UZS_ID)
                            ->using(function ($query) {
                                return $query->where('currency_id', Currency::USD_ID)->sum('debt');
                            })->numeric(),
                    ])
                    ->numeric(),

//                TextColumn::make('products')
//                    ->label('Товары')
//                    ->getStateUsing(fn() => 'Tavarlar')
//                    ->description(function (Order $record) {
//                        if ($record->items->isEmpty()) {
//                            return '—';
//                        }
//
//                        return $record->items
//                            ->map(fn($item) => "{$item->item->name} - {$item->amount}")
//                            ->implode(PHP_EOL);
//                    })
//                    ->limit(2, end: ' (more)'),

                TextColumn::make('products')
                    ->label('Товары')
                    ->getStateUsing(fn() => 'Tavarlar')
                    ->formatStateUsing(function ($state, Order $record) {
                        if ($record->items->isEmpty()) {
                            return '—';
                        }

                        return $record->items
                            ->map(fn($item) => "{$item->item->name} - {$item->amount}")
                            ->join('<br>');
                    })
                    ->html()
                    ->limit(200, end: ' (more)'),

                SelectColumn::make('status')
                    ->label('Статус')
                    ->options(OrderStatusesEnum::getAllAsOptions())
                    ->sortable(),
            ])
            ->filters([
                Filter::make('date')
                    ->schema([
                        DatePicker::make('date_from')
                            ->label('Дата с')
                            ->placeholder('Выберите дату'),
                        DatePicker::make('date_to')
                            ->label('Дата по')
                            ->placeholder('Выберите дату'),
                    ])
                    ->query(function ($query, $data) {
                        if (!empty($data['date_from'])) {
                            $query->whereDate('date', '>=', $data['date_from']);
                        }

                        if (!empty($data['date_to'])) {
                            $query->whereDate('date', '<=', $data['date_to']);
                        }

                        return $query;
                    }),

                Filter::make('customer_id')
                    ->schema([
                        Select::make('customer_id')
                            ->relationship('customer', 'name')
                            ->label('Клиент')
                            ->placeholder('Выберите клиента')
                            ->searchable()
                            ->preload()
                    ])
                    ->query(function ($query, $data) {
                        if (!$data['customer_id']) return $query;

                        return $query->where('customer_id', $data['customer_id']);
                    }),

                Filter::make('item_ids')
                    ->schema([
                        Select::make('item_ids')
                            ->relationship('items.item', 'name')
                            ->label('Товар')
                            ->multiple()
                            ->preload()
                            ->searchable()
                            ->placeholder('Выберите товар')
                    ])
                    ->query(function ($query, $data) {
                        if (!empty($data['item_ids'])) {

                            return $query->whereHas('items', function ($query) use ($data) {
                                $query->whereIn('item_id', $data['item_ids']);
                            });
                        }
                    }),

                SelectFilter::make('warehouse_id')
                    ->label('С какого склада')
                    ->options(Warehouse::query()->pluck('name', 'id')),

                SelectFilter::make('currency_id')
                    ->label('Валюта')
                    ->options(Currency::query()->pluck('name', 'id')),
            ], FiltersLayout::AboveContentCollapsible)
            ->defaultSort(fn($query) => $query->orderBy('date', 'desc')->orderBy('created_at', 'desc'))
            ->defaultKeySort(false)
            ->recordActions([
                ViewAction::make()
                    ->button()
                    ->label(''),
                EditAction::make()
                    ->button()
                    ->label(''),
                DeleteAction::make()
                    ->button()
                    ->label(''),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
