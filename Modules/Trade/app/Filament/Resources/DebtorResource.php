<?php

namespace Modules\Trade\Filament\Resources;

use Filament\Actions\ViewAction;
use Filament\Resources\Resource;
use Filament\Tables\Columns\Summarizers\Summarizer;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;
use Modules\Cash\Models\Currency;
use Modules\Trade\Filament\Resources\DebtorResource\Pages\ListDebtors;
use Modules\Trade\Models\Order;

class DebtorResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';

    protected static ?string $navigationLabel = 'Должники';

    protected static ?string $modelLabel = 'Должник';

    protected static string|\UnitEnum|null $navigationGroup = 'Торговля';

    protected static ?int $navigationSort = 2;

    protected static ?string $pluralModelLabel = 'Должники';

    public static function table(Table $table): Table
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

                TextColumn::make('summa')
                    ->label('Сумма заказа')
                    ->alignRight()
                    ->color('info')
                    ->suffix(fn(Order $record) => $record->currency_id ? " {$record->currency->name}" : '')
                    ->numeric(),

                TextColumn::make('paid')
                    ->label('Оплачено')
                    ->alignRight()
                    ->color('success')
                    ->suffix(fn(Order $record) => $record->currency_id ? " {$record->currency->name}" : '')
                    ->numeric(),

                TextColumn::make('debt')
                    ->label('Долг')
                    ->alignRight()
                    ->suffix(fn(Order $record) => $record->currency_id ? " {$record->currency->name}" : '')
                    ->numeric()
                    ->color(fn($state) => $state > 0 ? 'danger' : null)
                    ->summarize([
                        Summarizer::make()
                            ->label('Общий долг')
                            ->using(function (string $attribute, \Illuminate\Database\Query\Builder $query) {
                                // Get distinct currency IDs present in the filtered result set
                                $currencyIds = $query->clone()->select('currency_id')->distinct()->pluck('currency_id')->filter();

                                // Map currency id => name
                                $namesById = Currency::whereIn('id', $currencyIds)->pluck('name', 'id');

                                $parts = [];
                                foreach ($currencyIds as $cid) {
                                    $sum = (float) ($query->clone()->where('currency_id', $cid)->sum($attribute));
                                    $name = $namesById[$cid] ?? (string) $cid;
                                    $parts[] = sprintf('%s: %s', number_format($sum, 0, '.', ' '), $name);
                                }

                                return new HtmlString(implode('<br>', $parts));
                            }),
                    ]),
            ])
            ->filters([
                SelectFilter::make('customer_id')
                    ->label('Клиент')
                    ->relationship('customer', 'name')
                    ->searchable()
                    ->multiple()
                    ->preload(),
            ], FiltersLayout::AboveContent)
            ->defaultSort('debt', 'desc')
            ->modifyQueryUsing(fn(Builder $query) => $query->where('debt', '>', 0))
            ->recordActions([
                ViewAction::make()
                    ->label('Посмотреть заказ')
                    ->url(fn(Order $record): string => OrderResource::getUrl('view', ['record' => $record])),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDebtors::route('/'),
        ];
    }
}
