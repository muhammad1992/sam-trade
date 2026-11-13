<?php

namespace Modules\Cash\Filament\Resources;

use App\Models\CurrencyInnerRate;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
// use Modules\Cash\Filament\Resources\CurrencyInnerRateResource\RelationManagers;
use Filament\Tables\Table;
use Modules\Cash\Filament\Resources\CurrencyInnerRateResource\Pages;
use Modules\Cash\Filament\Resources\CurrencyInnerRateResource\Pages\ListCurrencyInnerRates;
use Modules\Cash\Models\Currency;

class CurrencyInnerRateResource extends Resource
{
    protected static ?string $model = CurrencyInnerRate::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-currency-dollar';

    protected static ?string $slug = 'currency-inner-rates';

    //    protected static ?string $label = 'Внутренние курсы валют';
    protected static ?string $label = 'Внутренний курc';

    //    protected static ?string $pluralLabel = 'Внутренние курсы валют';
    protected static ?string $pluralLabel = 'Внутренний курc';

    protected static string|\UnitEnum|null $navigationGroup = 'Финансы';

    protected static ?int $navigationSort = 6;

    //    protected static ?string $navigationLabel = 'Внутренние курсы валют';
    protected static ?string $navigationLabel = 'Внутренний курc';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('currency_id')
                    ->label('Валюта')
                    ->relationship('currency', 'name')
                    ->hidden()
                    ->default(Currency::USD_ID)
                    ->required(),
                TextInput::make('rate')
                    ->label('Курс')
                    ->required()
                    ->numeric(),
                DatePicker::make('date')
                    ->label('Дата')
                    ->default(date('Y-m-d'))
                    ->closeOnDateSelection()
                    ->native(false)
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([

                //                Tables\Columns\TextColumn::make('currency.name')
                //                    ->label('Валюта')
                //                    ->numeric()
                //                    ->sortable(),

                TextColumn::make('date')
                    ->label('Дата')
                    ->date()
                    ->sortable(),

                TextColumn::make('rate')
                    ->label('Курс')
                    ->numeric()
                    ->sortable(),
                //                Tables\Columns\TextColumn::make('created_at')
                //                    ->label('Дата создания')
                //                    ->dateTime()
                //                    ->sortable()
                //                    ->toggleable(isToggledHiddenByDefault: true),
                //                Tables\Columns\TextColumn::make('updated_at')
                //                    ->label('Дата изменения')
                //                    ->dateTime()
                //                    ->sortable()
                //                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCurrencyInnerRates::route('/'),
            //            'create' => Pages\CreateCurrencyInnerRate::route('/create'),
            //            'edit' => Pages\EditCurrencyInnerRate::route('/{record}/edit'),
        ];
    }
}
