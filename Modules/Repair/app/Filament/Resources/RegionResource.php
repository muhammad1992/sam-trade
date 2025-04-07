<?php

namespace Modules\Repair\Filament\Resources;

use App\Models\Province;
use App\Models\Region;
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
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Modules\Repair\Filament\Resources\RegionResource\Pages;

class RegionResource extends Resource
{
    protected static ?string $model = Region::class;

    protected static ?string $slug = 'regions';

    protected static ?string $label = 'Регион';
    protected static ?string $pluralLabel = 'Регионы';

    protected static ?string $navigationGroup = 'Данные';
    protected static ?int $navigationSort = 4;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::count();
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return static::getModel()::count() > 0 ? 'info' : 'gray';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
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
            'index' => Pages\ManageRegions::route('/'),
        ];
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['name'];
    }
}
