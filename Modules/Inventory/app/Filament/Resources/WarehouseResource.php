<?php

namespace Modules\Inventory\Filament\Resources;

use Carbon\Carbon;
use Filament\Forms\Components\DatePicker;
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

    protected static ?string $navigationGroup = 'Карточка';

    protected static ?int $navigationSort = 9;

    protected static ?string $navigationLabel = 'Склады';
    protected static ?string $label = 'Склад';

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('name')
                    ->label('Имя')
                    ->required(),

                Toggle::make('status')
                    ->label('Статус')
                    ->required(),

                DatePicker::make('created_at')
                    ->label('Дата создания')
                    ->default(now()),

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
//                Filter::make('date')
//                    ->form([
//                        DatePicker::make('date')->default(Carbon::today())->locale('uz'),
//                    ])->query(function ($query, array $data) {
//                        return $query->where('created_at', $data['date']);
//                    }),
                Filter::make('name')
                    ->form([
                        TextInput::make('value')->label('name'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['value'],
                                fn(Builder $query, $value): Builder => $query->where('name', 'like', '%' . $value . '%')
                            );
                    }),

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
            ],FiltersLayout::AboveContent)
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
            'index' => Pages\ListWarehouses::route('/'),
        ];
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['name'];
    }
}
