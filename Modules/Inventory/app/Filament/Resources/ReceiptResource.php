<?php

namespace Modules\Inventory\Filament\Resources;

use Filament\Schemas\Schema;
use Filament\Schemas\Components\Grid;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Modules\Inventory\Filament\Resources\ReceiptResource\Pages\ListReceipts;
use Filament\Forms;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Modules\Inventory\Filament\Resources\ReceiptResource\Pages;
use Modules\Inventory\Models\Warehouse;
use Modules\Trade\Models\Good;
use Modules\Inventory\Models\Receipt;

class ReceiptResource extends Resource
{
    protected static ?string $model = Receipt::class;

    protected static ?string $navigationLabel = "Приход";

    protected static ?string $modelLabel = 'Приход';

    protected static ?string $breadcrumb = 'Приход';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static string | \UnitEnum | null $navigationGroup = 'Склад';
    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make(2)
                    ->schema([
                        Select::make('item_id')
                            ->relationship('item', 'name', function ($query){
                                $query->orderBy('sort_order');
                            })
                            ->label('Товар')
                            ->searchable()
                            ->preload()
                            ->required(),

                        TextInput::make('amount')
                            ->label('Количество')
                            ->required(),

                        Select::make('warehouse_id')
                            ->label('Склад')
                            ->default(Warehouse::MainId)
                            ->relationship('warehouse', 'name')
                            ->required(),

                        DatePicker::make('date')
                            ->label('Дата создания')
                            ->required()
                            ->default(now()),

                        Grid::make(1)
                            ->columnSpan(2)
                            ->schema([
                                Textarea::make('note')
                                    ->label('Примечание')
                            ])
                    ])
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->groupingDirectionSettingHidden()
            ->groups([
                Group::make('date')
                    ->label('Дата')
                    ->date('d.m.Y')
                    ->orderQueryUsing(function ($query, $direction) {
                        $query->orderBy('date', 'desc');
                    }),
            ])
            ->columns([
                TextColumn::make('date')->label('Дата')
                    ->date('d.m.Y'),

                TextColumn::make('warehouse.name')
                    ->label('Склад')
                    ->wrap()
                    ->searchable()
                    ->sortable(),

                TextColumn::make('item.name')
                    ->label('Товар')
                    ->wrap()
                    ->searchable()
                    ->sortable(),

                TextColumn::make('amount')
                    ->label('Количество')
                    ->wrap()
                    ->summarize(Sum::make()->label('Сумма')->numeric())
                    ->sortable(),

                TextColumn::make('note')
                    ->label('Примечание')
                    ->wrap()
                    ->sortable(),
            ])
            ->filters([
                Filter::make('item')
                    ->schema([
                        Select::make('item_id')
                            ->label('Товар')
                            ->searchable()
                            ->options(Good::all()->pluck('name', 'id'))
                    ])
                    ->query(function ($query, $data) {
                        if ($data['item_id']) {
                            $query->where('item_id', $data['item_id']);
                        }
                    }),
            ], FiltersLayout::AboveContent)
//            ->filtersFormColumns(2)
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])->defaultSort('date', 'desc');
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListReceipts::route('/'),
        ];
    }
}
