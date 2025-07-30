<?php

namespace Modules\Inventory\Filament\Resources;

use Filament\Schemas\Schema;
use Filament\Schemas\Components\Grid;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Modules\Inventory\Filament\Resources\WarehouseResource\Pages\ListWarehouses;
use Carbon\Carbon;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Modules\Inventory\Filament\Resources\WarehouseResource\Pages;
use Modules\Inventory\Models\Warehouse;

class WarehouseResource extends Resource
{
    protected static ?string $model = Warehouse::class;

    protected static ?string $slug = 'warehouses';

    protected static ?string $navigationLabel = 'Список складов';
    protected static ?string $label = 'Список складов';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static string | \UnitEnum | null $navigationGroup = 'Склад';
    protected static ?int $navigationSort = 7;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make(1)
                    ->schema([
                        TextInput::make('name')
                            ->label('Имя')
                            ->required(),

                        Toggle::make('status')
                            ->label('Статус')
                            ->default(true)
                            ->required(),
                    ])

            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Имя')
                    ->wrap()
                    ->searchable()
                    ->sortable(),

                IconColumn::make('status')
                    ->boolean()
                    ->label('Статус'),

                TextColumn::make('created_at')->label('date')->date('d.m.Y')
            ])
            ->filters([
//                Filter::make('name')
//                    ->form([
//                        TextInput::make('value')->label('name'),
//                    ])
//                    ->query(function (Builder $query, array $data): Builder {
//                        return $query
//                            ->when(
//                                $data['value'],
//                                fn(Builder $query, $value): Builder => $query->where('name', 'like', '%' . $value . '%')
//                            );
//                    }),

                SelectFilter::make('status')
                    ->options(options: [
                        1 => 'Active',
                        2 => 'Not active',
                    ])
                    ->label('Status')
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['value'],
                                fn(Builder $query, $value): Builder => $query->where('status', $value == 2 ? 0 : 1)
                            );
                    }),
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
            'index' => ListWarehouses::route('/'),
        ];
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['name'];
    }
}
