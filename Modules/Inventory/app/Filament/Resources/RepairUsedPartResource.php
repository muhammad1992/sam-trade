<?php

namespace Modules\Inventory\Filament\Resources;

use Modules\Inventory\Filament\Resources\RepairUsedPartResource\Pages;
use Modules\Inventory\Filament\Resources\RepairUsedPartResource\RelationManagers;
use Modules\Inventory\Models\RepairUsedPart;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class RepairUsedPartResource extends Resource
{
    protected static ?string $model = RepairUsedPart::class;

    protected static ?string $navigationLabel = "Ремонт б/у запчастей";
    protected static ?string $breadcrumb = 'Ремонт б/у запчастей';
    protected static ?string $label = 'Ремонт б/у детали';

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $navigationGroup = 'Склад';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('repair_id')
                    ->label('Ремонт')
                    ->relationship('repair', 'id')
                    ->required(),
                Forms\Components\Select::make('part_id')
                    ->label('Часть')
                    ->relationship('part', 'name')
                    ->required(),
                Forms\Components\TextInput::make('amount')
                    ->label('Сумма')
                    ->required()
                    ->numeric()
                    ->default(1),
                Forms\Components\TextInput::make('price')
                    ->label('Цена')
                    ->required()
                    ->numeric()
                    ->prefix('$'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('repair.device_id')
                    ->label('Прибор')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('part.name')
                    ->label('Часть')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('amount')
                    ->label('Сумма')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('price')
                    ->label('Цена')
                    ->numeric()
                    ->sortable(),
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
            'index' => Pages\ListRepairUsedParts::route('/'),
//            'create' => Pages\CreateRepairUsedPart::route('/create'),
//            'edit' => Pages\EditRepairUsedPart::route('/{record}/edit'),
        ];
    }
}
