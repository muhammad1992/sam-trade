<?php

namespace Modules\Cash\Filament\Resources;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables\Actions\BulkActionGroup;
use Filament\Tables\Actions\DeleteAction;
use Filament\Tables\Actions\DeleteBulkAction;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Actions\ForceDeleteAction;
use Filament\Tables\Actions\ForceDeleteBulkAction;
use Filament\Tables\Actions\RestoreAction;
use Filament\Tables\Actions\RestoreBulkAction;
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

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $navigationGroup = 'Касса';
    protected static ?int $navigationSort = 2;
    protected static ?string $navigationLabel = 'Обмен валют';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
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
                    ->label('Из Количество'),

                TextColumn::make('fromCurrency.name')
                    ->label('Из валюты')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('to_amount')
                    ->label('В Количество'),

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
            ->actions([
                EditAction::make(),
                DeleteAction::make(),
                RestoreAction::make(),
                ForceDeleteAction::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                ]),
            ])->defaultSort('date', 'desc');
    }

    public static function getPages(): array
    {
        return [
//            'index' => \Modules\Cash\Filament\Resources\CurrencyExchangeResource\Pages\ListCurrencyExchanges::route('/'),
            'index' => \Modules\Cash\Filament\Resources\CurrencyExchangeResource\Pages\ManageCurrencyExchange::route('/'),
//            'create' => \Modules\Cash\Filament\Resources\CurrencyExchangeResource\Pages\CreateCurrencyExchange::route('/create'),
//            'edit' => EditCurrencyExchange::route('/{record}/edit'),
            'view' => Pages\ViewCurrencyExchange::route('/{record}'),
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
