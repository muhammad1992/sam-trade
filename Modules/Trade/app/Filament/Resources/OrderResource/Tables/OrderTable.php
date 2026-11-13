<?php

namespace Modules\Trade\Filament\Resources\OrderResource\Tables;

use App\Filament\GoodCategoryFields;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Columns\Summarizers\Summarizer;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\Expression;
use Illuminate\Support\HtmlString;
use Modules\Cash\Models\Currency;
use Modules\Inventory\Models\Warehouse;
use Modules\Trade\Enums\OrderStatusesEnum;
use Modules\Trade\Filament\Resources\CustomerResource\CustomerResource;
use Modules\Trade\Filament\Resources\OrderResource\OrderResource;
use Modules\Trade\Models\Order;
use Modules\Trade\Models\OrderItem;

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

                TextColumn::make('categories')
                    ->label('Категории')
                    ->badge()
                    ->placeholder('—')
                    ->state(fn (Order $record): array => $record->items
                        ->pluck('item.category.name')->filter()->unique()->values()->all())
                    ->toggleable(),

                TextColumn::make('customer.name')
                    ->label('Клиент')
                    ->searchable()
                    ->sortable()
                    ->url(fn (Order $record) => $record->customer_id ? CustomerResource::getUrl('view', ['record' => $record->customer_id]) : null)
                    ->toggleable(),

                //                TextColumn::make('items_sum_amount')
                //                    ->label('Количество товаров')
                //                    ->sum('items', 'amount'),

                TextColumn::make('total_amount')
                    ->label('Сумма')
                    ->alignRight()
                    ->getStateUsing(fn (Order $record) => $record->total_amount - $record->discount)
                    ->summarize([
                        Summarizer::make('total_amount_uzs_sum')
                            ->label('UZS')
                            ->hidden(fn ($livewire) => $livewire->tableFilters['currency_id']['value'] == Currency::USD_ID)
                            ->using(function (Builder $query) {
                                return $query->where('currency_id', Currency::UZS_ID)
                                    ->sum(new Expression('total_amount - discount'));
                            })->numeric(),
                        Summarizer::make('total_amount_usd_sum')
                            ->label('USD')
                            ->hidden(fn ($livewire) => $livewire->tableFilters['currency_id']['value'] == Currency::UZS_ID)
                            ->using(function ($query) {
                                return $query->where('currency_id', Currency::USD_ID)
                                    ->sum(new Expression('total_amount - discount'));
                            })->numeric(),
                    ])
                    ->suffix(fn (Order $record) => $record->currency_id ? " {$record->currency->name}" : '')
                    ->numeric()
                    ->toggleable(),

                TextColumn::make('paid_amount')
                    ->label('Оплачено')
                    ->alignRight()
                    ->summarize([
                        Summarizer::make('paid_amount_uzs_sum')
                            ->label('UZS')
                            ->hidden(fn ($livewire) => $livewire->tableFilters['currency_id']['value'] == Currency::USD_ID)
                            ->using(function ($query) {
                                return $query->where('currency_id', Currency::UZS_ID)->sum('paid_amount');
                            })->numeric(),
                        Summarizer::make('paid_amount_usd_sum')
                            ->label('USD')
                            ->hidden(fn ($livewire) => $livewire->tableFilters['currency_id']['value'] == Currency::UZS_ID)
                            ->using(function ($query) {
                                return $query->where('currency_id', Currency::USD_ID)->sum('paid_amount');
                            })->numeric(),
                    ])
                    ->suffix(fn (Order $record) => $record->currency_id ? " {$record->currency->name}" : '')
                    ->numeric()
                    ->toggleable(),

                TextColumn::make('remaining_amount')
                    ->label('Долг')
                    ->alignRight()
                    ->suffix(fn (Order $record) => $record->currency_id ? " {$record->currency->name}" : '')
                    ->sortable()
                    ->summarize([
                        Summarizer::make('remaining_amount_uzs_sum')
                            ->label('UZS')
                            ->hidden(fn ($livewire) => $livewire->tableFilters['currency_id']['value'] == Currency::USD_ID)
                            ->using(function ($query) {
                                return $query->where('currency_id', Currency::UZS_ID)->sum('remaining_amount');
                            })->numeric(),
                        Summarizer::make('remaining_amount_usd_sum')
                            ->label('USD')
                            ->hidden(fn ($livewire) => $livewire->tableFilters['currency_id']['value'] == Currency::UZS_ID)
                            ->using(function ($query) {
                                return $query->where('currency_id', Currency::USD_ID)->sum('remaining_amount');
                            })->numeric(),
                    ])
                    ->numeric()
                    ->toggleable(),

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
                    ->state(function (Order $record): string {
                        $item = $record->items->first();

                        if (! $item) {
                            return '—';
                        }

                        return ($item->item?->name ?? '—').' - '.(int) $item->amount.' шт'
                            .($record->items->count() > 1 ? ' ...' : '');
                    })
                    ->disabledClick(fn (Order $record): bool => $record->items->count() <= 1)
                    ->tooltip(fn (Order $record): ?string => $record->items->count() > 1 ? 'Показать все товары' : null)
                    ->action(
                        Action::make('viewProducts')
                            ->modalHeading('Товары')
                            ->disabled(fn (Order $record): bool => $record->items->count() <= 1)
                            ->schema([
                                RepeatableEntry::make('items')
                                    ->hiddenLabel()
                                    ->table([
                                        TableColumn::make('Товар'),
                                        TableColumn::make('Количество'),
                                    ])
                                    ->schema([
                                        TextEntry::make('item.name')->placeholder('—'),
                                        TextEntry::make('amount')->numeric(decimalPlaces: 0)->suffix(' шт'),
                                    ]),
                            ])
                            ->modalSubmitAction(false)
                            ->modalCancelActionLabel('Закрыть'),
                    )
                    ->summarize([
                        Summarizer::make('products_breakdown')
                            ->hiddenLabel()
                            ->using(function ($query): HtmlString {
                                $orderIds = (clone $query)->pluck('id');

                                if ($orderIds->isEmpty()) {
                                    return new HtmlString('—');
                                }

                                $items = OrderItem::query()
                                    ->whereIn('order_id', $orderIds)
                                    ->selectRaw('item_id, SUM(amount) AS total_amount')
                                    ->groupBy('item_id')
                                    ->with('item:id,name')
                                    ->get();

                                if ($items->isEmpty()) {
                                    return new HtmlString('—');
                                }

                                $total = (int) $items->sum('total_amount');

                                $lines = $items
                                    ->map(fn ($row) => e(optional($row->item)->name ?? '—').' - '.(int) $row->total_amount.' шт')
                                    ->implode('<br>');

                                return new HtmlString($lines.'<br><strong>Всего: '.$total.' шт</strong>');
                            }),
                    ])
                    ->toggleable(),

                TextColumn::make('note')
                    ->label('Примечание')
                    ->wrap()
                    ->lineClamp(5)
                    ->extraAttributes(['class' => 'max-w-xs wrap-anywhere'])
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('warehouses')
                    ->label('Склад')
                    ->badge()
                    ->color('gray')
                    ->placeholder('—')
                    ->state(fn (Order $record): array => $record->items
                        ->map(fn (OrderItem $item) => $item->warehouse?->name)
                        ->filter()
                        ->unique()
                        ->values()
                        ->all())
                    ->toggleable(isToggledHiddenByDefault: true),

                SelectColumn::make('status')
                    ->label('Статус')
                    ->options(OrderStatusesEnum::getAllAsOptions())
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Filter::make('date')
                    ->columns(2)
                    ->columnSpan(2)
                    ->schema([
                        DatePicker::make('date_from')
                            ->label('Дата с')
                            ->placeholder('Выберите дату'),
                        DatePicker::make('date_to')
                            ->label('Дата по')
                            ->placeholder('Выберите дату'),
                    ])
                    ->query(function ($query, $data) {
                        if (! empty($data['date_from'])) {
                            $query->whereDate('date', '>=', $data['date_from']);
                        }

                        if (! empty($data['date_to'])) {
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
                            ->preload(),
                    ])
                    ->query(function ($query, $data) {
                        if (! $data['customer_id']) {
                            return $query;
                        }

                        return $query->where('customer_id', $data['customer_id']);
                    }),

                GoodCategoryFields::filter('items.item', productFilterPath: 'item_ids.item_ids'),

                Filter::make('item_ids')
                    ->schema([
                        Select::make('item_ids')
                            ->relationship('items.item', 'name', modifyQueryUsing: fn (EloquentBuilder $query, Get $get): EloquentBuilder => GoodCategoryFields::constrainGoods($query, $get, '../category_id.value'))
                            ->label('Товар')
                            ->multiple()
                            ->preload()
                            ->searchable()
                            ->placeholder('Выберите товар'),
                    ])
                    ->query(function ($query, $data) {
                        if (! empty($data['item_ids'])) {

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
            ->modifyQueryUsing(fn ($query) => $query->with(['items.warehouse', 'items.item.category']))
            ->defaultSort(fn ($query) => $query->orderBy('date', 'desc')->orderBy('created_at', 'desc'))
            ->defaultKeySort(false)
            ->recordActions([
                ViewAction::make()
                    ->button()
                    ->label(''),
                //                EditAction::make()
                //                    ->button()
                //                    ->label(''),
                Action::make('barcodes')
                    ->label('')
                    ->icon('heroicon-o-pencil-square')
                    ->color('info')
                    ->button()
                    ->url(fn ($record) => OrderResource::getUrl('barcode-edit', ['record' => $record])),
                Action::make('receipt-html')
                    ->label('')
                    ->icon('heroicon-s-printer')
                    ->color('success')
                    ->button()
                    ->tooltip('Квитанция')
                    ->url(fn (Order $record) => route('orders.receipt', $record))
                    ->openUrlInNewTab(),
                Action::make('receipt')
                    ->label('')
                    ->icon('heroicon-o-printer')
                    ->color('info')
                    ->button()
                    ->tooltip('Квитанция (QZ Tray)')
                    ->modalContent(fn (Order $record) => view(
                        'filament.pages.actions.print-order-receipt',
                        ['order' => $record],
                    ))
                    ->modalSubmitAction(false)
                    ->modalCancelAction(false)
                    ->closeModalByClickingAway()
                    ->closeModalByEscaping(),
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
