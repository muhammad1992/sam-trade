<?php

namespace Modules\Cash\Filament\Resources;

use App\Models\CurrencyInnerRate;
use Modules\Cash\Filament\Resources\CurrencyInnerRateResource\Pages;
//use Modules\Cash\Filament\Resources\CurrencyInnerRateResource\RelationManagers;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Modules\Cash\Models\Currency;

class CurrencyInnerRateResource extends Resource
{
    protected static ?string $model = CurrencyInnerRate::class;

    protected static ?string $navigationIcon = 'heroicon-o-currency-dollar';

    protected static ?string $slug = 'currency-inner-rate';

//    protected static ?string $label = 'Внутренние курсы валют';
    protected static ?string $label = 'Внутренний курc';
//    protected static ?string $pluralLabel = 'Внутренние курсы валют';
    protected static ?string $pluralLabel = 'Внутренний курc';

    protected static ?string $navigationGroup = 'Торговля';
    protected static ?int $navigationSort = 4;
//    protected static ?string $navigationLabel = 'Внутренние курсы валют';
    protected static ?string $navigationLabel = 'Внутренний курc';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('currency_id')
                    ->label('Валюта')
                    ->relationship('currency', 'name')
                    ->hidden()
                    ->default(Currency::USD_ID)
                    ->required(),
                Forms\Components\TextInput::make('rate')
                    ->label('Курс')
                    ->required()
                    ->numeric(),
                Forms\Components\DatePicker::make('date')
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

                Tables\Columns\TextColumn::make('date')
                    ->label('Дата')
                    ->date()
                    ->sortable(),

                Tables\Columns\TextColumn::make('rate')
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
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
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
            'index' => Pages\ListCurrencyInnerRates::route('/'),
//            'create' => Pages\CreateCurrencyInnerRate::route('/create'),
//            'edit' => Pages\EditCurrencyInnerRate::route('/{record}/edit'),
        ];
    }
}
