<?php

namespace Modules\Cash\Filament\Resources;

use App\Filament\Resources\CurrencyExchangeResource\Pages;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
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
                DatePicker::make('date'),

                TextInput::make('amount')
                    ->required()
                    ->numeric(),

                Select::make('from_currency_id')
                    ->relationship('fromCurrency', 'name')
                    ->searchable()
                    ->required(),

                Select::make('to_currency_id')
                    ->relationship('toCurrency', 'name')
                    ->searchable()
                    ->required(),

                Select::make('cashbox_id')
                    ->relationship('cashbox', 'name')
                    ->searchable()
                    ->required(),

                TextInput::make('note'),

                Placeholder::make('created_at')
                    ->label('Created Date')
                    ->content(fn(?CurrencyExchange $record): string => $record?->created_at?->diffForHumans() ?? '-'),

                Placeholder::make('updated_at')
                    ->label('Last Modified Date')
                    ->content(fn(?CurrencyExchange $record): string => $record?->updated_at?->diffForHumans() ?? '-'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('date')
                    ->date(),

                TextColumn::make('amount'),

                TextColumn::make('fromCurrency.name')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('toCurrency.name')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('cashbox.name')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('note'),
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
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => \Modules\Cash\Filament\Resources\CurrencyExchangeResource\Pages\ListCurrencyExchanges::route('/'),
            'create' => \Modules\Cash\Filament\Resources\CurrencyExchangeResource\Pages\CreateCurrencyExchange::route('/create'),
            'edit' => \Modules\Cash\Filament\Resources\CurrencyExchangeResource\Pages\EditCurrencyExchange::route('/{record}/edit'),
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
