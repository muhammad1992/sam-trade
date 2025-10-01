<?php

namespace Modules\Cash\Filament\Resources;

use Filament\Schemas\Schema;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ForceDeleteBulkAction;
use Modules\Cash\Filament\Resources\CurrencyExchangeResource\Pages\ManageCurrencyExchange;
use Modules\Cash\Filament\Resources\CurrencyExchangeResource\Pages\CreateCurrencyExchange;
use Modules\Cash\Filament\Resources\CurrencyExchangeResource\Pages\ViewCurrencyExchange;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Modules\Cash\Filament\Resources\CurrencyExchangeResource\Pages;
use Modules\Cash\Models\CurrencyExchange;

class CurrencyExchangeResource extends Resource
{
    protected static ?string $model = CurrencyExchange::class;

    protected static ?string $slug = 'currency-exchanges';

    protected static ?string $label = 'Обмен валюты';
    protected static ?string $pluralLabel = 'Обмен валют';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static string | \UnitEnum | null $navigationGroup = 'Касса';
    protected static ?int $navigationSort = 2;
    protected static ?string $navigationLabel = 'Обмен валют';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                DatePicker::make('date')
                    ->label('Дата')
                    ->default(date('Y-m-d'))
                    ->required(),

                Select::make('cashbox_id')
                    ->relationship('cashbox', 'name')
                    ->label('Касса')
                    ->required(),

                Textarea::make('note')
                    ->label('Примечание')
                    ->columnSpan(2),

                TextInput::make('from_amount')
                    ->label('Из Количество')
                    ->required()
                    ->numeric(),

                Select::make('from_currency_id')
                    ->relationship('fromCurrency', 'name')
                    ->label('Из валюты')
                    ->required(),

                TextInput::make('to_amount')
                    ->label('В Количество')
                    ->required()
                    ->numeric(),

                Select::make('to_currency_id')
                    ->relationship('toCurrency', 'name')
                    ->label('В валюту')
                    ->required(),

//                Placeholder::make('created_at')
//                    ->label('Дата создания')
//                    ->content(fn(?CurrencyExchange $record): string => $record?->created_at?->diffForHumans() ?? '-'),
//
//                Placeholder::make('updated_at')
//                    ->label('Дата последнего изменения')
//                    ->content(fn(?CurrencyExchange $record): string => $record?->updated_at?->diffForHumans() ?? '-'),
            ])->columns(4);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('date')
                    ->label('Дата')
                    ->date()
                    ->sortable(),

                TextColumn::make('from_amount')
                    ->label('Из Количество')
                    ->numeric()
                    ->alignRight(),

                TextColumn::make('fromCurrency.name')
                    ->label('Из валюты')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('to_amount')
                    ->label('В Количество')
                    ->numeric()
                    ->alignRight(),

                TextColumn::make('toCurrency.name')
                    ->label('В валюту')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('cashbox.name')
                    ->label('Касса')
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
            ->defaultSort(fn($query) => $query->orderBy('date', 'desc')->orderBy('created_at', 'desc'))
            ->defaultKeySort(false);
    }

    public static function getPages(): array
    {
        return [
//            'index' => \Modules\Cash\Filament\Resources\CurrencyExchangeResource\Pages\ListCurrencyExchanges::route('/'),
            'index' => ManageCurrencyExchange::route('/'),
            'create' => CreateCurrencyExchange::route('/create'),
//            'edit' => EditCurrencyExchange::route('/{record}/edit'),
            'view' => ViewCurrencyExchange::route('/{record}'),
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
        return parent::getGlobalSearchEloquentQuery()->with(['fromCurrency', 'toCurrency', 'cashbox']);
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['fromCurrency.name', 'toCurrency.name', 'cashbox.name'];
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        $details = [];

        if ($record->fromCurrency) {
            $details['FromCurrency'] = $record->fromCurrency->name;
        }

        if ($record->toCurrency) {
            $details['ToCurrency'] = $record->toCurrency->name;
        }

        if ($record->cashbox) {
            $details['Cashbox'] = $record->cashbox->name;
        }

        return $details;
    }
}
