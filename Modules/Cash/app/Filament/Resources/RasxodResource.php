<?php

namespace Modules\Cash\Filament\Resources;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;
use Modules\Cash\Filament\Resources\RasxodResource\Pages;
use Modules\Cash\Filament\Resources\RasxodResource\RelationManagers;
use Modules\Cash\Models\Rasxod;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Modules\Inventory\Models\Warehouse;

class RasxodResource extends Resource
{
    protected static ?string $model = Warehouse::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $navigationLabel = "Расход";

    protected static ?string $breadcrumb = 'Расход';
    protected static ?string $label = 'Расход';
    protected static ?string $navigationGroup = 'Касса';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Grid::make(3)
                    ->schema([
                        TextInput::make('summa')
                            ->label('Сумма')
                            ->numeric()
                            ->default(0)
                            ->required(),

                        Select::make('valyuta')
                            ->label('Валюта'),
                        DatePicker::make('date')
                            ->default(date(now()))
                            ->required(),
//                        Grid::make(1)
//                            ->columns(2)
//                            ->schema([
                        Textarea::make('note')
                            ->label('Примечание')
                            ->columnSpan(2)
                            ->required(),
                        Select::make('valyuta')
                            ->label('Валюта'),
//                            ])
                    ]),




            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('date')->label('Дата')->date('d.m.Y'),
                TextColumn::make('warehouse')
                    ->label('Категория')
                    ->wrap()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('summa')
                    ->label('Сумма')
                    ->numeric()
                    ->wrap()
                    ->searchable()
                    ->sortable(),

                TextColumn::make('valyuta')
                    ->label('Валюта')
                    ->wrap()
                    ->searchable()
                    ->sortable(),

                TextColumn::make('note')
                    ->label('Примечание')
                    ->wrap()
                    ->searchable()
                    ->sortable(),

                TextColumn::make('url')
                    ->label('Силка')
                    ->wrap()
                    ->searchable()
                    ->sortable()
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make()->label(''),
                Tables\Actions\DeleteAction::make()->label(''),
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
            'index' => Pages\ListRasxods::route('/'),
//            'create' => Pages\CreateRasxod::route('/create'),
//            'edit' => Pages\EditRasxod::route('/{record}/edit'),
        ];
    }
}
