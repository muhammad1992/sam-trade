<?php

namespace Modules\Repair\Filament\Resources;

use App\Filament\Resources\DeviceCategoryResource\Pages;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables\Actions\BulkActionGroup;
use Filament\Tables\Actions\DeleteAction;
use Filament\Tables\Actions\DeleteBulkAction;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Repair\Models\DeviceCategory;

class DeviceCategoryResource extends Resource
{
    protected static ?string $model = DeviceCategory::class;

    protected static ?string $slug = 'device-categories';

    protected static ?string $navigationGroup = 'Карточка';

    protected static ?int $navigationSort = 8;

    protected static ?string $navigationLabel = 'Категории устройств';
    protected static ?string $label = 'Категория устройства';

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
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

                TextInput::make('status')
                    ->required()
                    ->label('Статус')
                    ->integer(),

                Placeholder::make('created_at')
                    ->label('Дата создания')
                    ->content(fn(?DeviceCategory $record): string => $record?->created_at?->diffForHumans() ?? '-'),

                Placeholder::make('updated_at')
                    ->label('Дата последнего изменения')
                    ->content(fn(?DeviceCategory $record): string => $record?->updated_at?->diffForHumans() ?? '-'),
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
            ->actions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => \Modules\Repair\Filament\Resources\DeviceCategoryResource\Pages\ListDeviceCategories::route('/'),
//            'create' => \Modules\Repair\Filament\Resources\DeviceCategoryResource\Pages\CreateDeviceCategory::route('/create'),
//            'edit' => \Modules\Repair\Filament\Resources\DeviceCategoryResource\Pages\EditDeviceCategory::route('/{record}/edit'),
        ];
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['name'];
    }
}
