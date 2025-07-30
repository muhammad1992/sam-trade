<?php

namespace Modules\Repair\Filament\Resources;

use Filament\Schemas\Schema;
use Modules\Repair\Models\DeviceType;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Modules\Repair\Filament\Resources\ServiceResource\Pages\ListServices;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Modules\Repair\Filament\Resources\ServiceResource\Pages;
use Modules\Repair\Models\Service;

class ServiceResource extends Resource
{
    protected static ?string $model = Service::class;

    protected static ?string $slug = 'services';

    protected static string | \UnitEnum | null $navigationGroup = 'Данные';

    protected static ?int $navigationSort = 5;

    protected static ?string $navigationLabel = 'Услуги';
    protected static ?string $label = 'Услуга';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-rectangle-stack';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('type_id')
                    ->label('Тип устройства')
                    ->relationship('type', 'name')
                    ->required(),

                TextInput::make('name')
                    ->label('Название')
                    ->required(),

                TextInput::make('price')
                    ->label('Цена, $')
                    ->numeric()
                    ->suffix('$')
                    ->required(),

                TextInput::make('title_uz')
                    ->label('Название уз'),

                TextInput::make('title_ru')
                    ->label('Название ру'),

                TextInput::make('description_uz')
                    ->label('Описание уз'),

                TextInput::make('description_ru')
                    ->label('Описание ру'),

                Toggle::make('status')
                    ->label('Актив')
                    ->default(1)
                    ->required(),

                Placeholder::make('created_at')
                    ->label('Дата создания')
                    ->content(fn(?Service $record): string => $record?->created_at?->diffForHumans() ?? '-'),

                Placeholder::make('updated_at')
                    ->label('Дата последнего изменения')
                    ->content(fn(?Service $record): string => $record?->updated_at?->diffForHumans() ?? '-'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('type.name')
                    ->wrap()
                    ->label('Тип устройства'),

                TextColumn::make('name')
                    ->label('Название')
                    ->wrap()
                    ->searchable()
                    ->sortable(),

                TextInputColumn::make('price')
                    ->label('Цена, $')
                    ->inputMode('decimal')
                    ->type('number')
                    ->alignCenter()
                    ->width('30px')
                    ->searchable()
                    ->sortable(),


                TextColumn::make('title_uz')
                    ->searchable()
                    ->label('Название уз')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->wrap(),

                TextColumn::make('title_ru')
                    ->label('Название ру')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->wrap(),

                TextColumn::make('description_uz')
                    ->label('Описание уз')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->searchable(),

                TextColumn::make('description_ru')
                    ->label('Описание ру')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->searchable(),

                ToggleColumn::make('status')
                    ->alignCenter()
                    ->label('Актив'),
            ])
            ->filters([
                SelectFilter::make('type_id')
                    ->label('Тип устройства')
                    ->relationship('type', 'name')
                    ->options(
                        DeviceType::orderBy('id')->pluck('name', 'id')
                    ),
            ], layout: FiltersLayout::AboveContent)
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('sort_order');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListServices::route('/'),
        ];
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['name'];
    }
}
