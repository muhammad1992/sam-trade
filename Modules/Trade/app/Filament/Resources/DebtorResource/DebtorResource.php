<?php

namespace Modules\Trade\Filament\Resources\DebtorResource;

use Filament\Resources\Resource;
use Filament\Tables\Actions\Action;
use Filament\Tables\Columns\ColumnGroup;
use Filament\Tables\Columns\Summarizers\Summarizer;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Modules\Cash\Models\Currency;
use Modules\Trade\Filament\Actions\EditOpeningBalanceAction;
use Modules\Trade\Filament\Resources\DebtorResource\Pages\ListDebtors;
use Modules\Trade\Filament\Resources\CustomerResource\CustomerResource;
use Modules\Trade\Models\Customer;
use Modules\Trade\Models\DebtLedger;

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

        return (string) DebtLedger::query()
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
                    ->searchable()
                    ->sortable(),

                ColumnGroup::make('Долг', [
                    TextColumn::make('uzs_balance')
                        ->label('UZS')
                        ->alignCenter()
                        ->numeric()
//                        ->suffix(' сум')
                        ->getStateUsing(fn(DebtLedger $record) => $record->uzs_balance > 0 ? $record->uzs_balance : null)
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
                                ->numeric()
                        ]),

                    TextColumn::make('usd_balance')
                        ->label('USD')
                        ->alignCenter()
                        ->numeric()
                        ->suffix(' $')
                        ->getStateUsing(fn(DebtLedger $record) => $record->usd_balance > 0 ? $record->usd_balance : null)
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
                                ->numeric()
                        ]),
                ]),
            ])
            ->filters([
                SelectFilter::make('customer_id')
                    ->label('Клиент')
                    ->options(fn() => Customer::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->searchable()
                    ->multiple()
                    ->preload(),
            ], FiltersLayout::AboveContentCollapsible)
            ->defaultSort('customer_id')
            ->modifyQueryUsing(function (Builder $query) {
                // Get latest balance for each customer per currency
                $uzsId = Currency::UZS_ID;
                $usdId = Currency::USD_ID;

                $query
                    ->select([
                        DB::raw('customer_id as id'),
                        'customer_id',
                        DB::raw("SUM(CASE WHEN currency_id = {$uzsId} THEN balance ELSE 0 END) as uzs_balance"),
                        DB::raw("SUM(CASE WHEN currency_id = {$usdId} THEN balance ELSE 0 END) as usd_balance"),
                    ])
                    ->whereIn('id', function ($subQuery) {
                        $subQuery->select(DB::raw('MAX(id)'))
                            ->from('debt_ledgers')
                            ->groupBy('customer_id', 'currency_id');
                    })
                    ->groupBy('customer_id')
                    ->havingRaw("SUM(CASE WHEN currency_id = {$uzsId} THEN balance ELSE 0 END) > 0
                                 OR SUM(CASE WHEN currency_id = {$usdId} THEN balance ELSE 0 END) > 0");
            })
            ->defaultKeySort(false)
            ->recordUrl(function (DebtLedger $record): string {
                // Open CustomerResource view page
                return CustomerResource::getUrl('view', ['record' => $record->customer_id]);
            });
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDebtors::route('/'),
        ];
    }
}
