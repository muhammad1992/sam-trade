<?php

namespace Modules\Trade\Filament\Resources\DevicePackageResource;

use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Modules\Trade\Filament\Resources\DevicePackageResource\Pages\DevicePackageFormPage;
use Modules\Trade\Filament\Resources\DevicePackageResource\Pages\ListDevicePackages;
use Modules\Trade\Filament\Resources\DevicePackageResource\Pages\ViewDevicePackage;
use Modules\Trade\Filament\Resources\DevicePackageResource\RelationManagers\DevicesRelationManager;
use Modules\Trade\Filament\Resources\DevicePackageResource\Schemas\DevicePackageForm;
use Modules\Trade\Filament\Resources\DevicePackageResource\Tables\DevicePackageTable;
use Modules\Trade\Models\DevicePackage;

class DevicePackageResource extends Resource
{
    protected static ?string $model = DevicePackage::class;

    protected static ?string $label = 'Коробка';
    protected static ?string $pluralLabel = 'Коробки';

    protected static ?string $slug = 'device-packages';

    protected static string|\UnitEnum|null $navigationGroup = 'Данные';

    protected static ?int $navigationSort = 3;
    protected static ?string $navigationLabel = 'Коробки';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-archive-box';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $breadcrumb = 'Коробки';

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
            'create' => DevicePackageFormPage::route('/create'),
            'view' => ViewDevicePackage::route('/{record}'),
            'edit' => DevicePackageFormPage::route('/{record}/edit'),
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
