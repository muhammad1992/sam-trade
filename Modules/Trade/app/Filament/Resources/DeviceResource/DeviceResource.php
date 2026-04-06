<?php

namespace Modules\Trade\Filament\Resources\DeviceResource;

use Filament\Resources\Resource;
use Filament\Tables\Table;
use Modules\Trade\Filament\Resources\DeviceResource\Pages\ListDevices;
use Modules\Trade\Filament\Resources\DeviceResource\Tables\DeviceTable;
use Modules\Trade\Models\Device;

class DeviceResource extends Resource
{
    protected static ?string $model = Device::class;

    protected static ?string $label = 'Устройство';

    protected static ?string $pluralLabel = 'Устройства';

    protected static ?string $slug = 'devices';

    protected static string|\UnitEnum|null $navigationGroup = 'Данные';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Устройства';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cpu-chip';

    public static function table(Table $table): Table
    {
        return DeviceTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDevices::route('/'),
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
