<?php

namespace Modules\Trade\Filament\Resources\DeviceReturnResource;

use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Modules\Trade\Filament\Resources\DeviceReturnResource\Pages\CreateDeviceReturn;
use Modules\Trade\Filament\Resources\DeviceReturnResource\Pages\EditDeviceReturn;
use Modules\Trade\Filament\Resources\DeviceReturnResource\Pages\ListDeviceReturns;
use Modules\Trade\Filament\Resources\DeviceReturnResource\Pages\ViewDeviceReturn;
use Modules\Trade\Filament\Resources\DeviceReturnResource\Schemas\DeviceReturnForm;
use Modules\Trade\Filament\Resources\DeviceReturnResource\Schemas\DeviceReturnInfolist;
use Modules\Trade\Filament\Resources\DeviceReturnResource\Tables\DeviceReturnTable;
use Modules\Trade\Models\DeviceReturn;

class DeviceReturnResource extends Resource
{
    protected static ?string $model = DeviceReturn::class;

    protected static ?string $label = 'Возврат';

    protected static ?string $pluralLabel = 'Возвраты';

    protected static ?string $slug = 'device-returns';

    protected static string|\UnitEnum|null $navigationGroup = 'Торговля';

    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'Возвраты';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-arrow-uturn-left';

    public static function form(Schema $schema): Schema
    {
        return DeviceReturnForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return DeviceReturnInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DeviceReturnTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDeviceReturns::route('/'),
            'create' => CreateDeviceReturn::route('/create'),
            'view' => ViewDeviceReturn::route('/{record}'),
            'edit' => EditDeviceReturn::route('/{record}/edit'),
        ];
    }
}
