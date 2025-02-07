<?php

namespace Modules\Cash\Filament\Resources;

use Filament\Forms\Components\Select;
use Modules\Cash\Filament\Resources\SalesResource\Pages;
use Modules\Cash\Filament\Resources\SalesResource\RelationManagers;
use Modules\Cash\Models\Sales;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Modules\Repair\Models\DeviceType;

class SalesResource extends Resource
{
    protected static ?string $model = Sales::class;

    protected static ?string $navigationLabel = "Продажи";

    protected static ?string $modelLabel = 'Продажи';

    protected static ?string $breadcrumb = 'Продажи';

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $navigationGroup = 'Склад';
    protected static ?int $navigationSort = 5;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\DatePicker::make('date')
                    ->label('Дата создания')
                    ->native(false)
                    ->required(),
                Forms\Components\Select::make('warehouse_id')
                    ->label('Склад')
                    ->relationship('warehouse', 'name')
                    ->required(),
                Select::make('type_id')
                    ->label('Тип устройства')
                    ->searchable()
                    ->reactive()
                    ->options(DeviceType::all()->pluck('name', 'id'))
                    ->afterStateUpdated(fn(callable $set) => $set('item_id', null))
                    ->default(fn($record) => $record?->item?->type_id)
                    ->required(),

                Forms\Components\Select::make('item_id')
                    ->label('Запчасть')
                    ->reactive()
                    ->searchable()
                    ->options(function (callable $get) {
                        $typeId = $get('type_id');
                        if (!$typeId) {
                            return [];
                        }
                        return DeviceType::find($typeId)->parts()
                            ->select('device_parts.id', 'device_parts.name')
                            ->pluck('name', 'id');
                    })
                    ->default(fn($record) => $record?->item_id)
                    ->required(),
                Forms\Components\TextInput::make('price')
                    ->label('Цена')
                    ->numeric(),
                Forms\Components\TextInput::make('amount')
                    ->label('Количество')
                    ->required()
                    ->numeric(),
                Forms\Components\TextInput::make('note')
                    ->label('Примечание')
                    ->required()
                    ->numeric(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('date')
                    ->label('Дата создания')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('warehouse.name')
                    ->label('Склад')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('item.name')
                    ->label('Запчасть')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('price')
                    ->label('Цена')
                    ->sortable(),
                Tables\Columns\TextColumn::make('amount')
                    ->label('Количество')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('note')
                    ->label('Примечание')
                    ->numeric()
                    ->sortable(),
//                Tables\Columns\TextColumn::make('created_at')
//                    ->dateTime()
//                    ->sortable()
//                    ->toggleable(isToggledHiddenByDefault: true),
//                Tables\Columns\TextColumn::make('updated_at')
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
            'index' => Pages\ListSales::route('/'),
//            'create' => Pages\CreateSales::route('/create'),
//            'edit' => Pages\EditSales::route('/{record}/edit'),
        ];
    }
}
