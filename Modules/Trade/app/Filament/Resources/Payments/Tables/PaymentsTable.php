<?php

namespace Modules\Trade\Filament\Resources\Payments\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\Currency;
use Modules\Trade\Filament\Resources\CustomerResource\CustomerResource;
use Modules\Trade\Filament\Resources\OrderResource\OrderResource;
use Modules\Trade\Models\Customer;
use Modules\Trade\Models\OrderPayment;

class PaymentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->label('#')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('date')
                    ->label('Дата')
                    ->date('d.m.Y')
                    ->sortable(),

                TextColumn::make('customer.name')
                    ->label('Клиент')
                    ->getStateUsing(fn (OrderPayment $record) => $record->customer ? $record->customer->name : $record->order?->customer?->name)
//                    ->sortable()
//                    ->searchable()
                    ->url(fn ($record) => $record->customer_id ? CustomerResource::getUrl('view', ['record' => $record->customer_id]) : null)
                    ->color('primary'),

                TextColumn::make('order_id')
                    ->label('Заказ')
                    ->sortable()
                    ->searchable()
                    ->formatStateUsing(fn ($state) => $state ? "Заказ #{$state}" : '—')
                    ->url(fn ($record) => $record->order_id ? OrderResource::getUrl('view', ['record' => $record->order_id]) : null)
                    ->color(fn ($state) => $state ? 'info' : 'gray'),

                TextColumn::make('amount')
                    ->label('Сумма')
                    ->numeric()
                    ->sortable()
                    ->alignEnd()
                    ->summarize([
                        Sum::make()
                            ->label('Итого')
                            ->numeric(),
                    ]),

                TextColumn::make('currency.name')
                    ->label('Валюта')
                    ->badge()
                    ->sortable(),

                TextColumn::make('exchange_rate')
                    ->label('Курс')
                    ->numeric()
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('cashbox.name')
                    ->label('Касса')
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('note')
                    ->label('Описание')
                    ->limit(50)
                    ->toggleable()
                    ->searchable()
                    ->placeholder('—'),

                TextColumn::make('created_at')
                    ->label('Создано')
                    ->dateTime('d.m.Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('customer_id')
                    ->label('Клиент')
                    ->options(fn () => Customer::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->searchable()
                    ->multiple()
                    ->preload()
                    ->query(function (Builder $query, array $data): Builder {
                        if (! isset($data['values']) || empty($data['values'])) {
                            return $query;
                        }

                        return $query->where(function ($query) use ($data) {
                            $query->whereIn('customer_id', $data['values'])
                                ->orWhereHas('order', function ($query) use ($data) {
                                    $query->whereIn('customer_id', $data['values']);
                                });
                        });
                    }),

                SelectFilter::make('currency_id')
                    ->label('Валюта')
                    ->options(fn () => Currency::all()->pluck('name', 'id'))
                    ->multiple(),

                SelectFilter::make('cashbox_id')
                    ->label('Касса')
                    ->options(fn () => Cashbox::all()->pluck('name', 'id'))
                    ->searchable()
                    ->multiple()
                    ->preload(),

                Filter::make('date_range')
                    ->label('Диапазон дат')
                    ->form([
                        DatePicker::make('date_from')
                            ->label('От'),
                        DatePicker::make('date_to')
                            ->label('До'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['date_from'],
                                fn (Builder $query, $date): Builder => $query->whereDate('date', '>=', $date),
                            )
                            ->when(
                                $data['date_to'],
                                fn (Builder $query, $date): Builder => $query->whereDate('date', '<=', $date),
                            );
                    }),

                SelectFilter::make('has_order')
                    ->label('Связь с заказом')
                    ->options([
                        'with_order' => 'С заказом',
                        'without_order' => 'Без заказа',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        if (! isset($data['value'])) {
                            return $query;
                        }

                        return match ($data['value']) {
                            'with_order' => $query->whereNotNull('order_id'),
                            'without_order' => $query->whereNull('order_id'),
                            default => $query,
                        };
                    }),
            ], FiltersLayout::AboveContentCollapsible)
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('date', 'desc');
    }
}
