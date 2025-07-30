<?php

namespace Modules\Repair\Filament\Resources;

use Filament\Schemas\Schema;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Modules\Repair\Filament\Resources\DeviceTypeResource\Pages\ListDeviceTypes;
use Modules\Repair\Filament\Resources\DeviceTypeResource\Pages;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Repair\Models\DeviceType;

class DeviceTypeResource extends Resource
{
    protected static ?string $model = DeviceType::class;

    protected static ?string $slug = 'device-types';

    protected static string | \UnitEnum | null $navigationGroup = 'Данные';

    protected static ?int $navigationSort = 7;

    protected static ?string $navigationLabel = 'Типы устройств';
    protected static ?string $label = 'Тип устройства';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-rectangle-stack';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Имя')
                    ->required(),

                TextInput::make('title_uz')
                    ->label('Название уз'),

                TextInput::make('title_ru')
                    ->label('Название ru'),

                TextInput::make('description_uz')
                    ->label('Описание уз'),

                TextInput::make('description_ru')
                    ->label('Описание ру'),

                Toggle::make('status')
                    ->required()
                    ->label('Статус'),

                Placeholder::make('created_at')
                    ->label('Дата создания')
                    ->content(fn(?DeviceType $record): string => $record?->created_at?->diffForHumans() ?? '-'),

                Placeholder::make('updated_at')
                    ->label('Дата последнего изменения')
                    ->content(fn(?DeviceType $record): string => $record?->updated_at?->diffForHumans() ?? '-'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->wrap()
                    ->label('Имя')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('title_uz')
                    ->searchable()
                    ->wrap()
                    ->label('Название уз'),

                TextColumn::make('title_ru')
                    ->searchable()
                    ->wrap()
                    ->label('Название ру'),

                TextColumn::make('description_uz')
                    ->searchable()
                    ->wrap()
                    ->label('Описание уз'),

                TextColumn::make('description_ru')
                    ->searchable()
                    ->wrap()
                    ->label('Описание ру'),

                IconColumn::make('status')
                    ->boolean()
                    ->label('Статус'),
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

    public static function getPages(): array
    {
        return [
            'index' => ListDeviceTypes::route('/'),
//            'create' => Pages\CreateDeviceType::route('/create'),
//            'edit' => Pages\EditDeviceType::route('/{record}/edit'),
        ];
    }

//    public static function getGloballySearchableAttributes(): array
//    {
//        return ['name'];
//    }
}
