<?php

namespace Modules\Cash\Filament\Resources;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Modules\Cash\Filament\Resources\CurrencyRateResource\Pages;
use Modules\Cash\Models\Currency;
use Modules\Cash\Models\CurrencyRate;

//use Modules\Cash\Filament\Resources\CurrencyRateResource\RelationManagers;

class CurrencyRateResource extends Resource
{
    protected static ?string $model = CurrencyRate::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $slug = 'currency-rate';

//    protected static ?string $label = 'Курс валюты';
    protected static ?string $label = 'Курс';
//    protected static ?string $pluralLabel = 'Курс валюты';
    protected static ?string $pluralLabel = 'Курс';

    protected static ?string $navigationGroup = 'Касса';
    protected static ?int $navigationSort = 8;
//    protected static ?string $navigationLabel = 'Курс валюты';
    protected static ?string $navigationLabel = 'Курс';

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
            ])->defaultSort('date', 'desc');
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
            'index' => Pages\ListCurrencyRates::route('/'),
//            'create' => Pages\CreateCurrencyRate::route('/create'),
//            'edit' => Pages\EditCurrencyRate::route('/{record}/edit'),
        ];
    }
}
