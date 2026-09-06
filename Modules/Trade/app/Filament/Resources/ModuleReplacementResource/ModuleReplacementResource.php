<?php

namespace Modules\Trade\Filament\Resources\ModuleReplacementResource;

use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Modules\Trade\Filament\Resources\ModuleReplacementResource\Pages\ListModuleReplacements;
use Modules\Trade\Filament\Resources\ModuleReplacementResource\Pages\ViewModuleReplacement;
use Modules\Trade\Filament\Resources\ModuleReplacementResource\Schemas\ModuleReplacementInfolist;
use Modules\Trade\Filament\Resources\ModuleReplacementResource\Tables\ModuleReplacementTable;
use Modules\Trade\Models\ModuleReplacement;

class ModuleReplacementResource extends Resource
{
    protected static ?string $model = ModuleReplacement::class;

    protected static ?string $label = 'Замена модуля';

    protected static ?string $pluralLabel = 'Замены модулей';

    protected static ?string $slug = 'module-replacements';

    protected static string|\UnitEnum|null $navigationGroup = 'Торговля';

    protected static ?int $navigationSort = 5;

    protected static ?string $navigationLabel = 'Замены модулей';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-arrows-right-left';

    public static function infolist(Schema $schema): Schema
    {
        return ModuleReplacementInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ModuleReplacementTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListModuleReplacements::route('/'),
            'view' => ViewModuleReplacement::route('/{record}'),
        ];
    }
}
