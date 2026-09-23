<?php

namespace Modules\Inventory\Filament\Resources;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Inventory\Filament\Resources\RepairUsedPartResource\Pages;
use Modules\Inventory\Filament\Resources\RepairUsedPartResource\Pages\ListRepairUsedParts;
use Modules\Repair\Models\RepairUsedPart;

class RepairUsedPartResource extends Resource
{
    protected static ?string $model = RepairUsedPart::class;

    protected static ?string $navigationLabel = 'Ремонт б/у товаров';

    protected static ?string $breadcrumb = 'Ремонт б/у товаров';

    protected static ?string $label = 'Ремонт б/у товара';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static string|\UnitEnum|null $navigationGroup = 'Склад';

    protected static bool $shouldRegisterNavigation = false;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('repair_id')
                    ->label('Ремонт')
                    ->relationship('repair', 'id')
                    ->required(),
                Select::make('part_id')
                    ->label('Товар')
                    ->relationship('part', 'name')
                    ->required(),
                TextInput::make('amount')
                    ->label('Сумма')
                    ->required()
                    ->numeric()
                    ->default(1),
                TextInput::make('price')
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
                TextColumn::make('repair.device_id')
                    ->label('Прибор')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('part.name')
                    ->label('Товар')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('amount')
                    ->label('Сумма')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('price')
                    ->label('Цена')
                    ->numeric()
                    ->sortable(),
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
            'index' => ListRepairUsedParts::route('/'),
            //            'create' => Pages\CreateRepairUsedPart::route('/create'),
            //            'edit' => Pages\EditRepairUsedPart::route('/{record}/edit'),
        ];
    }
}
