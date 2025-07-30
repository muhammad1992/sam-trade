<?php

namespace Modules\Trade\Filament\Resources;

use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Tables\Filters\Filter;
use Illuminate\Database\Eloquent\Builder;
use Modules\Trade\Filament\Clusters\Trade;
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
                    ->numeric(),

                TextColumn::make('paid')
                    ->label('Оплачено')
                    ->alignRight()
                    ->numeric(),

                TextColumn::make('debt')
                    ->label('Долг')
                    ->alignRight()
                    ->sortable()
                    ->numeric()
                    ->color('danger'),

                TextColumn::make('status')
                    ->label('Статус')
                    ->badge(),
            ])
            ->filters([
                Filter::make('has_debt')
                    ->label('Только с долгом')
                    ->query(fn (Builder $query): Builder => $query->where('debt', '>', 0))
                    ->default(),
            ])
            ->defaultSort('debt', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->where('debt', '>', 0))
            ->recordActions([
                // Add view action to see order details
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDebtors::route('/'),
        ];
    }
}
