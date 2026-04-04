<?php

namespace Modules\Trade\Filament\Resources\DevicePackageResource;

use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Modules\Repair\Models\DevicePackage;
use Modules\Trade\Filament\Resources\DevicePackageResource\Pages\CreateDevicePackage;
use Modules\Trade\Filament\Resources\DevicePackageResource\Pages\EditDevicePackage;
use Modules\Trade\Filament\Resources\DevicePackageResource\Pages\ListDevicePackages;
use Modules\Trade\Filament\Resources\DevicePackageResource\Pages\ViewDevicePackage;
use Modules\Trade\Filament\Resources\DevicePackageResource\RelationManagers\DevicesRelationManager;
use Modules\Trade\Filament\Resources\DevicePackageResource\Schemas\DevicePackageForm;
use Modules\Trade\Filament\Resources\DevicePackageResource\Tables\DevicePackageTable;

class DevicePackageResource extends Resource
{
    protected static ?string $model = DevicePackage::class;

    protected static ?string $label = 'Коробка';
    protected static ?string $pluralLabel = 'Коробки';

    protected static ?string $slug = 'device-packages';

    protected static string|\UnitEnum|null $navigationGroup = 'Данные';

    protected static ?int $navigationSort = 2;
    protected static ?string $navigationLabel = 'Коробки';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-archive-box';

    public static function form(Schema $schema): Schema
    {
        return DevicePackageForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DevicePackageTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            DevicesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDevicePackages::route('/'),
            'create' => CreateDevicePackage::route('/create'),
            'view' => ViewDevicePackage::route('/{record}'),
            'edit' => EditDevicePackage::route('/{record}/edit'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::count();
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return static::getModel()::count() > 0 ? 'success' : 'gray';
    }
}
