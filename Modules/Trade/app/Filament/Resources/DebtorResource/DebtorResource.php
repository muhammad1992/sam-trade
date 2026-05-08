<?php

namespace Modules\Trade\Filament\Resources\DebtorResource;

use Filament\Resources\Resource;
use Filament\Tables\Columns\ColumnGroup;
use Filament\Tables\Columns\Summarizers\Summarizer;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Modules\Cash\Models\Currency;
use Modules\Trade\Filament\Resources\CustomerResource\CustomerResource;
use Modules\Trade\Filament\Resources\DebtorResource\Pages\ListDebtors;
use Modules\Trade\Filament\Resources\OrderResource\OrderResource;
use Modules\Trade\Models\Customer;
use Modules\Trade\Models\DebtLedger;
use Modules\Trade\Models\Order;

class DebtorResource extends Resource
{
    protected static ?string $model = DebtLedger::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-arrow-trending-down';

    protected static ?string $navigationLabel = 'Должники';

    protected static ?string $modelLabel = 'Должник';

    protected static string|\UnitEnum|null $navigationGroup = 'Торговля';

    protected static ?int $navigationSort = 4;

    protected static ?string $slug = 'debtors';

    protected static ?string $pluralModelLabel = 'Должники';

    public static function getNavigationBadge(): ?string
    {
        $uzsId = Currency::UZS_ID;
        $usdId = Currency::USD_ID;

        $customerCount = DebtLedger::query()
            ->select('customer_id')
            ->whereIn('id', function ($subQuery) {
                $subQuery->select(DB::raw('MAX(id)'))
                    ->from('debt_ledgers')
                    ->groupBy('customer_id', 'currency_id');
            })
            ->groupBy('customer_id')
            ->havingRaw("SUM(CASE WHEN currency_id = {$uzsId} THEN balance ELSE 0 END) > 0
                         OR SUM(CASE WHEN currency_id = {$usdId} THEN balance ELSE 0 END) > 0")
            ->count();

        $orphanOrderCount = Order::query()
            ->whereNull('customer_id')
            ->where('remaining_amount', '>', 0)
            ->count();

        return (string) ($customerCount + $orphanOrderCount);
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('customer.name')
                    ->label('Клиент')
                    ->getStateUsing(function (DebtLedger $record) {
                        if ($record->customer_id) {
                            return $record->customer?->name;
                        }

                        return filled($record->note) ? $record->note : '—';
                    })
                    ->extraCellAttributes(fn (DebtLedger $record): array => $record->customer_id
                        ? []
                        : ['class' => 'bg-warning-100 dark:bg-warning-500/20'])
                    ->searchable(query: function (Builder $query, string $search) {
                        $query->where(function ($q) use ($search) {
                            $q->whereExists(function ($sub) use ($search) {
                                $sub->select(DB::raw(1))
                                    ->from('customers as c')
                                    ->whereColumn('c.id', 'debt_ledgers.customer_id')
                                    ->where('c.name', 'ilike', "%{$search}%");
                            })->orWhere('debt_ledgers.note', 'ilike', "%{$search}%");
                        });
                    })
                    ->sortable(['customer_id']),

                ColumnGroup::make('Долг', [
                    TextColumn::make('uzs_balance')
                        ->label('UZS')
                        ->alignCenter()
                        ->numeric()
//                        ->suffix(' сум')
                        ->getStateUsing(fn (DebtLedger $record) => $record->uzs_balance > 0 ? $record->uzs_balance : null)
                        ->placeholder('—')
                        ->summarize([
                            Summarizer::make()
                                ->using(function ($query) {
                                    // Faqat musbat balanslarni qo'shish (dolg)
                                    return $query->get()->sum(function ($record) {
                                        return $record->uzs_balance > 0 ? $record->uzs_balance : 0;
                                    });
                                })
                                ->suffix(' сум')
                                ->numeric(),
                        ]),

                    TextColumn::make('usd_balance')
                        ->label('USD')
                        ->alignCenter()
                        ->numeric()
                        ->suffix(' $')
                        ->getStateUsing(fn (DebtLedger $record) => $record->usd_balance > 0 ? $record->usd_balance : null)
                        ->placeholder('—')
                        ->summarize([
                            Summarizer::make()
                                ->using(function ($query) {
                                    // Faqat musbat balanslarni qo'shish (dolg)
                                    return $query->get()->sum(function ($record) {
                                        return $record->usd_balance > 0 ? $record->usd_balance : 0;
                                    });
                                })
                                ->suffix(' $')
                                ->numeric(),
                        ]),
                ]),
            ])
            ->filters([
                SelectFilter::make('customer_id')
                    ->label('Клиент')
                    ->options(fn () => Customer::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->searchable()
                    ->multiple()
                    ->preload(),
            ], FiltersLayout::AboveContentCollapsible)
            ->defaultSort(fn ($query) => $query->orderByDesc('uzs_balance')->orderByDesc('usd_balance'))
            ->modifyQueryUsing(function (Builder $query) {
                $uzsId = Currency::UZS_ID;
                $usdId = Currency::USD_ID;

                // Aggregated debt per customer (latest balance per currency)
                $customerDebts = DebtLedger::query()
                    ->selectRaw("customer_id as id, customer_id, NULL::bigint as order_id, NULL::text as note,
                        SUM(CASE WHEN currency_id = {$uzsId} THEN balance ELSE 0 END) as uzs_balance,
                        SUM(CASE WHEN currency_id = {$usdId} THEN balance ELSE 0 END) as usd_balance")
                    ->whereIn('id', function ($subQuery) {
                        $subQuery->select(DB::raw('MAX(id)'))
                            ->from('debt_ledgers')
                            ->groupBy('customer_id', 'currency_id');
                    })
                    ->groupBy('customer_id')
                    ->havingRaw("SUM(CASE WHEN currency_id = {$uzsId} THEN balance ELSE 0 END) > 0
                                 OR SUM(CASE WHEN currency_id = {$usdId} THEN balance ELSE 0 END) > 0");

                // Orders without customer that still have remaining debt — shown as separate rows
                $orphanOrders = Order::query()
                    ->selectRaw("(-id) as id, NULL::bigint as customer_id, id as order_id, note,
                        CASE WHEN currency_id = {$uzsId} THEN remaining_amount ELSE 0 END as uzs_balance,
                        CASE WHEN currency_id = {$usdId} THEN remaining_amount ELSE 0 END as usd_balance")
                    ->whereNull('customer_id')
                    ->where('remaining_amount', '>', 0);

                $combined = $customerDebts->toBase()->unionAll($orphanOrders->toBase());

                $query->fromSub($combined, 'debt_ledgers');
            })
            ->defaultKeySort(false)
            ->recordUrl(function (DebtLedger $record): ?string {
                if ($record->customer_id) {
                    return CustomerResource::getUrl('view', ['record' => $record->customer_id]);
                }

                if ($record->order_id) {
                    return OrderResource::getUrl('view', ['record' => $record->order_id]);
                }

                return null;
            });
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDebtors::route('/'),
        ];
    }
}
