<?php

namespace Modules\Trade\Filament\Resources\DebtorResource;

use Filament\Resources\Resource;
use Filament\Tables\Columns\Summarizers\Summarizer;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;
use Modules\Cash\Models\Currency;
use Modules\Trade\Enums\OrderStatusesEnum;
use Modules\Trade\Filament\Resources\DebtorResource\Pages\ListDebtors;
use Modules\Trade\Filament\Resources\OrderResource\OrderResource;
use Modules\Trade\Models\Customer;
use Modules\Trade\Models\Order;

class DebtorResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';

    protected static ?string $navigationLabel = 'Должники';

    protected static ?string $modelLabel = 'Должник';

    protected static string|\UnitEnum|null $navigationGroup = 'Торговля';

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'debtors';

    protected static ?string $pluralModelLabel = 'Должники';

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('customer.name')
                    ->label('Клиент')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('debt')
                    ->label('Долг')
                    ->alignRight()
                    ->suffix(fn(Order $record) => $record->currency_id ? " {$record->currency->name}" : '')
                    ->numeric()
                    ->summarize([
                        Summarizer::make()
                            ->label('Общий долг')
                            ->using(function (string $attribute, \Illuminate\Database\Query\Builder $query) {
                                // Distinct currencies present in the current result set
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
                    ->options(fn() => Customer::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->searchable()
                    ->multiple()
                    ->preload()
                    ->query(function (Builder $query, array $data) {
                        if (! empty($data)) {
                            $ids = array_values(array_filter($data));
                            if (! empty($ids)) {
                                $query->whereIn('customer_id', $ids);
                            }
                        }

                        return $query;
                    }),
            ], FiltersLayout::AboveContent)
            ->defaultSort('debt', 'desc')
            ->modifyQueryUsing(function (Builder $query) {
                // Aggregate debts by customer and currency
                $query
                    ->where('debt', '>', 0)
                    ->selectRaw('(customer_id+ currency_id*1000000000000000) as id, customer_id, currency_id, SUM(debt) as debt')
                    ->groupBy('customer_id', 'currency_id');
            })
            ->defaultKeySort(false)
            ->defaultSort('customer_id')
            ->recordUrl(function (Order $record): string {
                // Open OrderResource list with Completed tab and filtered by customer
                return OrderResource::getUrl('index', [
                    'tab' => OrderStatusesEnum::COMPLETED->label(),
                    'filters' => [
                        'customer_id' => [
                            'customer_id' => $record->customer_id,
                        ],
                    ],
                ]);
            });
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDebtors::route('/'),
        ];
    }
}
