<?php

namespace Modules\Cash\Filament\Resources;

use Filament\Schemas\Schema;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Modules\Cash\Filament\Resources\CurrencyRateResource\Pages\ListCurrencyRates;
use Filament\Forms;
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

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $slug = 'currency-rate';

//    protected static ?string $label = 'Курс валюты';
    protected static ?string $label = 'Курс';
//    protected static ?string $pluralLabel = 'Курс валюты';
    protected static ?string $pluralLabel = 'Курс';

    protected static string | \UnitEnum | null $navigationGroup = 'Касса';
    protected static ?int $navigationSort = 8;
//    protected static ?string $navigationLabel = 'Курс валюты';
    protected static ?string $navigationLabel = 'Курс';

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
            'index' => ListCurrencyRates::route('/'),
//            'create' => Pages\CreateCurrencyRate::route('/create'),
//            'edit' => Pages\EditCurrencyRate::route('/{record}/edit'),
        ];
    }
}
