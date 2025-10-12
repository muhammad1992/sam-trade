<?php

namespace Modules\Trade\Filament\Resources\CustomerResource\Widgets;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Database\Eloquent\Builder;
use Modules\Cash\Models\Currency;
use Modules\Trade\Filament\Resources\OrderResource\OrderResource;
use Modules\Trade\Models\DebtLedger;

class DebtLedgerTable extends BaseWidget
{
    public ?int $customerId = null;

    protected int | string | array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('История задолженности')
            ->query(
                DebtLedger::query()
                    ->with(['currency', 'order', 'payment'])
                    ->where('customer_id', $this->customerId)
            )
            ->columns([
                TextColumn::make('date')
                    ->label('Дата')
                    ->date('d.m.Y')
                    ->sortable(query: function ($query, string $direction): Builder {
                        return $query
                            ->orderBy('date', $direction)
                            ->orderBy('id', $direction);
                    }),

                TextColumn::make('type')
                    ->label('Тип')
                    ->badge()
                    ->color(fn(string $state): string => match ($state) {
                        'debit' => 'danger',
                        'credit' => 'success',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn(string $state): string => match ($state) {
                        'debit' => 'Дебет',
                        'credit' => 'Кредит',
                        default => $state,
                    })
                    ->sortable(),

                TextColumn::make('reference_type')
                    ->label('Операция')
                    ->badge()
                    ->color(fn(string $state): string => match ($state) {
                        'opening' => 'info',
                        'order' => 'primary',
                        'payment' => 'success',
                        'adjustment' => 'warning',
                        'change' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn(string $state): string => match ($state) {
                        'opening' => 'Начальный баланс',
                        'order' => 'Заказ',
                        'payment' => 'Оплата',
                        'adjustment' => 'Корректировка',
                        'change' => 'Возврат',
                        default => $state,
                    }),

                TextColumn::make('amount')
                    ->label('Сумма')
                    ->alignRight()
                    ->numeric()
                    ->sortable(),

                TextColumn::make('debt')
                    ->label('Долг')
                    ->alignRight()
                    ->numeric()
                    ->getStateUsing(fn(DebtLedger $record) => $record->balance > 0 ? $record->balance : null)
                    ->placeholder('—')
                    ->color('danger'),

                TextColumn::make('advance')
                    ->label('Предоплата')
                    ->alignRight()
                    ->numeric()
                    ->getStateUsing(fn(DebtLedger $record) => $record->balance < 0 ? abs($record->balance) : null)
                    ->placeholder('—')
                    ->color('success'),

                TextColumn::make('currency.name')
                    ->label('Валюта')
                    ->alignCenter()
                    ->sortable(query: function ($query, string $direction): Builder {
                        return $query
                            ->orderBy('currency_id', $direction)
                            ->orderBy('date', 'desc')
                            ->orderBy('id', 'desc');
                    }),

                TextColumn::make('description')
                    ->label('Описание')
                    ->limit(30)
                    ->searchable(),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label('Тип')
                    ->options([
                        'debit' => 'Дебет',
                        'credit' => 'Кредит',
                    ])
                    ->placeholder('Все типы'),

                SelectFilter::make('reference_type')
                    ->label('Операция')
                    ->options([
                        'opening' => 'Начальный баланс',
                        'order' => 'Заказ',
                        'payment' => 'Оплата',
                        'adjustment' => 'Корректировка',
                        'change' => 'Возврат',
                    ])
                    ->placeholder('Все операции'),

                SelectFilter::make('currency_id')
                    ->label('Валюта')
                    ->options(Currency::all()->pluck('name', 'id'))
                    ->placeholder('Все валюты'),
            ])
            ->deferLoading()
            ->defaultSort(fn($query) => $query->orderBy('date', 'desc')->orderBy('id', 'desc'))
            ->paginated([10, 25, 50, 100])
            ->defaultPaginationPageOption(50)
            ->recordUrl(function (DebtLedger $record): ?string {
                if ($record->order_id) {
                    if ($record->payment_id) {
                        // Agar payment ham bo'lsa, Платежи tabni ochish
                        return OrderResource::getUrl('view', [
                            'record' => $record->order_id,
                            'relation' => 1, // 1 = Платежи tab index
                        ]);
                    }

                    // Faqat order bo'lsa, Товары tabni ochish
                    return OrderResource::getUrl('view', [
                        'record' => $record->order_id,
                        'relation' => 0, // 0 = Товары tab index
                    ]);
                }

                // Order'siz payment (umumiy to'lov)
                if ($record->payment_id && class_exists(\Modules\Trade\Filament\Resources\Payments\PaymentResource::class)) {
                    return \Modules\Trade\Filament\Resources\Payments\PaymentResource::getUrl('view', [
                        'record' => $record->payment_id,
                    ]);
                }

                return null;
            })
            ->striped();
    }
}
