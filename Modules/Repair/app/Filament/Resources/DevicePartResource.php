<?php

namespace Modules\Repair\Filament\Resources;

use Modules\Repair\Filament\Resources\DevicePartResource\Pages;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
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
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use IbrahimBougaoua\FilamentSortOrder\Actions\DownStepAction;
use IbrahimBougaoua\FilamentSortOrder\Actions\UpStepAction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Repair\Models\DevicePart;
use Modules\Repair\Models\DeviceType;

class DevicePartResource extends Resource
{
    protected static ?string $model = DevicePart::class;

    protected static ?string $label = 'Запчасть';
    protected static ?string $pluralLabel = 'Запчасти';

    protected static ?string $slug = 'device-parts';

    protected static ?string $navigationGroup = 'Данные';

    protected static ?int $navigationSort = 6;
    protected static ?string $navigationLabel = 'Запчасти';

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Select::make('type_id')
                    ->label('Типы устройств')
                    ->multiple()
                    ->relationship('types', 'name')
                    ->options(
                        DeviceType::orderBy('id')->pluck('name', 'id')
                    )
                    ->required(),

                TextInput::make('name')
                    ->label('Название')
                    ->required(),

                TextInput::make('price')
                    ->label('Цена')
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
                    ->content(fn(?DevicePart $record): string => $record?->created_at?->diffForHumans() ?? '-'),

                Placeholder::make('updated_at')
                    ->label('Дата последнего изменения')
                    ->content(fn(?DevicePart $record): string => $record?->updated_at?->diffForHumans() ?? '-'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('types.name')
//                    ->getStateUsing(function ($record){
//                        dd($record->types);
//                    })
                    ->wrap()
                    ->badge()
                    ->searchable()
                    ->label('Типы устройств')
                    ->sortable(),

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
                    ->relationship('types', 'name')
                    ->searchable(false)
                    ->options(
                        DeviceType::orderBy('id')->pluck('name', 'id')
                    ),
            ], layout: FiltersLayout::AboveContent)
            ->actions([
                EditAction::make(),
                DeleteAction::make(),
                DownStepAction::make()->label('Вниз'),
                UpStepAction::make()->label('Вверх'),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('sort_order');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDeviceParts::route('/'),
        ];
    }

//    public static function getGlobalSearchEloquentQuery(): Builder
//    {
//        return parent::getGlobalSearchEloquentQuery()->with(['type']);
//    }
//
//    public static function getGloballySearchableAttributes(): array
//    {
//        return ['name', 'type.name'];
//    }

//    public static function getGlobalSearchResultDetails(Model $record): array
//    {
//        $details = [];
//
//        if ($record->type) {
//            $details['Type'] = $record->type->name;
//        }
//
//        return $details;
//    }
}
