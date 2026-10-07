<?php

namespace Modules\Cash\Filament\Resources;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Modules\Cash\Filament\Resources\CashboxTransferResource\Pages\CreateCashboxTransfer;
use Modules\Cash\Filament\Resources\CashboxTransferResource\Pages\EditCashboxTransfer;
use Modules\Cash\Filament\Resources\CashboxTransferResource\Pages\ManageCashboxTransfer;
use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\CashboxBalance;
use Modules\Cash\Models\CashboxTransfer;
use Modules\Cash\Models\Currency;

class CashboxTransferResource extends Resource
{
    protected static ?string $model = CashboxTransfer::class;

    protected static ?string $slug = 'cashbox-transfers';

    protected static ?string $label = 'Перевод между кассами';

    protected static ?string $pluralLabel = 'Переводы между кассами';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static string|\UnitEnum|null $navigationGroup = 'Касса';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Переводы между кассами';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                DatePicker::make('date')
                    ->label('Дата')
                    ->default(date('Y-m-d'))
                    ->live()
                    ->required(),

                Select::make('from_cashbox_id')
                    ->options(fn (Get $get): array => static::getCashboxOptions($get('date')))
                    ->label('От касса')
                    ->required(),

                Select::make('to_cashbox_id')
                    ->options(fn (Get $get): array => static::getCashboxOptions($get('date')))
                    ->label('До касса')
                    ->required(),

                TextInput::make('amount')
                    ->label('Количество')
                    ->required()
                    ->numeric(),

                Select::make('currency_id')
                    ->relationship('currency', 'name')
                    ->label('Валюта')
                    ->required(),

                TextInput::make('note')
                    ->label('Примечание'),

                //                Placeholder::make('created_at')
                //                    ->label('Created Date')
                //                    ->content(fn(?CashboxTransfer $record): string => $record?->created_at?->diffForHumans() ?? '-'),
                //
                //                Placeholder::make('updated_at')
                //                    ->label('Last Modified Date')
                //                    ->content(fn(?CashboxTransfer $record): string => $record?->updated_at?->diffForHumans() ?? '-'),
            ]);
    }

    /**
     * @return array<int, string>
     */
    private static function getCashboxOptions(?string $date): array
    {
        $cashboxBalances = CashboxBalance::getBalancesByCashbox($date ?: today()->toDateString())
            ->groupBy('cashbox_id');
        $currencies = Currency::query()->orderBy('id')->get();

        return Cashbox::query()->orderBy('name')->get()
            ->mapWithKeys(function (Cashbox $cashbox) use ($cashboxBalances, $currencies): array {
                $balances = $cashboxBalances->get($cashbox->id, collect())->pluck('amount', 'currency_id');
                $balanceLabel = $currencies->map(fn (Currency $currency): string => number_format((float) ($balances[$currency->id] ?? 0), 2, ',', ' ').' '.$currency->code
                )->implode(' · ');

                return [$cashbox->id => $cashbox->name.' — '.$balanceLabel];
            })->all();
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('date')
                    ->label('Дата')
                    ->date()
                    ->sortable(),

                TextColumn::make('fromCashbox.name')
                    ->label('От касса')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('toCashbox.name')
                    ->label('До касса')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('amount')
                    ->label('Количество')
                    ->numeric()
                    ->alignRight(),

                TextColumn::make('currency.name')
                    ->label('Валюта')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('note')
                    ->label('Примечание'),
            ])
            ->filters([
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
                RestoreAction::make(),
                ForceDeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort(fn ($query) => $query->orderBy('date', 'desc')->orderBy('created_at', 'desc'))
            ->defaultKeySort(false);
    }

    public static function getPages(): array
    {
        return [
            //            'index' => \Modules\Cash\Filament\Resources\CashboxTransferResource\Pages\ListCashboxTransfers::route('/'),
            'index' => ManageCashboxTransfer::route('/'),
            'create' => CreateCashboxTransfer::route('/create'),
            'edit' => EditCashboxTransfer::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }

    public static function getGlobalSearchEloquentQuery(): Builder
    {
        return parent::getGlobalSearchEloquentQuery()->with(['fromCashbox', 'toCashbox', 'currency']);
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['fromCashbox.name', 'toCashbox.name', 'currency.name'];
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        $details = [];

        if ($record->fromCashbox) {
            $details['FromCashbox'] = $record->fromCashbox->name;
        }

        if ($record->toCashbox) {
            $details['ToCashbox'] = $record->toCashbox->name;
        }

        if ($record->currency) {
            $details['Currency'] = $record->currency->name;
        }

        return $details;
    }
}
