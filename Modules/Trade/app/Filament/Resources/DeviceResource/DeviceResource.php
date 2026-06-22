<?php

namespace Modules\Trade\Filament\Resources\DeviceResource;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Modules\Trade\Enums\DeviceStatusEnum;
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

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                TextInput::make('barcode')
                    ->label('Штрих-код')
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(255),

                Select::make('model_id')
                    ->label('Товар')
                    ->relationship('model', 'name')
                    ->required()
                    ->searchable()
                    ->preload(),

                TextInput::make('factory_number')
                    ->label('Заводской номер')
                    ->maxLength(255),

                Select::make('status')
                    ->label('Статус')
                    ->options(DeviceStatusEnum::getAllAsOptions())
                    ->required(),
            ]);
    }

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
