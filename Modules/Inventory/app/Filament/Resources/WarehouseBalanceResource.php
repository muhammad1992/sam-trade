<?php

namespace Modules\Inventory\Filament\Resources;

use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Modules\Inventory\Filament\Resources\WarehouseBalanceResource\Pages\ListWarehouseBalances;
use Modules\Inventory\Models\WarehouseBalance;

class WarehouseBalanceResource extends Resource
{
    protected static ?string $model = WarehouseBalance::class;

    protected static ?string $navigationLabel = 'Остаток';

    protected static ?string $breadcrumb = 'Остаток';

    protected static ?string $label = 'Остаток';

    protected static ?string $pluralLabel = 'Остаток';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static string|\UnitEnum|null $navigationGroup = 'Склад';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([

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
            'index' => ListWarehouseBalances::route('/'),
        ];
    }
}
