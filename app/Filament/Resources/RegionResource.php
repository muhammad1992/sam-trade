<?php

namespace App\Filament\Resources;

use Filament\Schemas\Schema;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use App\Filament\Resources\RegionResource\Pages\ManageRegions;
use App\Filament;
use App\Filament\Resources\RegionResource\Pages;
use App\Models\Province;
use App\Models\Region;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class RegionResource extends Resource
{
    protected static ?string $model = Region::class;

    protected static ?string $slug = 'regions';

    protected static ?string $label = 'Регион';
    protected static ?string $pluralLabel = 'Регионы';

    protected static string | \UnitEnum | null $navigationGroup = 'Данные';
    protected static ?int $navigationSort = 4;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-rectangle-stack';

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::count();
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return static::getModel()::count() > 0 ? 'info' : 'gray';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('province_id')
                    ->relationship('province', 'name')
                    ->required()
                    ->label('Область'),

                TextInput::make('power_station_number')
                    ->label('Номер электростанции')
                    ->inputMode('numeric')
                    ->type('number')
                    ->rules(['integer'])
                    ->required(),

                TextInput::make('name')
                    ->label('Регион')
                    ->required(),

                Toggle::make('status')
                    ->label('Актив')
                    ->default(1)
                    ->required(),

//                Placeholder::make('created_at')
//                    ->label('Created Date')
//                    ->hidden(fn($operation) => $operation === 'create')
//                    ->content(fn(?Region $record): string => $record?->created_at?->diffForHumans() ?? '-'),
//
//                Placeholder::make('updated_at')
//                    ->label('Last Modified Date')
//                    ->hidden(fn($operation) => $operation === 'create')
//                    ->content(fn(?Region $record): string => $record?->updated_at?->diffForHumans() ?? '-'),
            ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('province.name')
                    ->alignCenter()
                    ->label('Область'),

                TextInputColumn::make('power_station_number')
                    ->label('Номер электростанции')
                    ->inputMode('numeric')
                    ->type('number')
                    ->rules(['integer'])
                    ->alignCenter()
                    ->width('30px')
                    ->searchable()
                    ->sortable(),

                TextInputColumn::make('name')
                    ->searchable()
                    ->alignCenter()
                    ->label('Регион')
                    ->sortable(),

                ToggleColumn::make('status')
                    ->alignCenter()
                    ->label('Актив'),
            ])
            ->filters([
                SelectFilter::make('province_id')
                    ->relationship('province', 'name')
                    ->options(
                        Province::orderBy('name')->pluck('name', 'id')->toArray()
                    )
                    ->label('Область'),

            ], FiltersLayout::AboveContent)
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
            'index' => ManageRegions::route('/'),
        ];
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['name'];
    }
}
