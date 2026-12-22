<?php

namespace Modules\Inventory\Filament\Resources;

use Filament\Resources\Resource;
use Modules\Inventory\Filament\Resources\OutFlowResource\Pages\ListOutFlows;
use Modules\Inventory\Models\OutFlow;

class OutFlowResource extends Resource
{
    protected static ?string $model = OutFlow::class;

    protected static ?string $modelLabel = 'Расход';

    protected static ?string $breadcrumb = 'Расход';

    protected static ?string $navigationLabel = 'Расход';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static string|\UnitEnum|null $navigationGroup = 'Склад';

    protected static ?int $navigationSort = 2;

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOutFlows::route('/'),
            //            'create' => Pages\CreateOutFlow::route('/create'),
            //            'edit' => Pages\EditOutFlow::route('/{record}/edit'),
        ];
    }
}
