<?php

namespace Modules\Inventory\Filament\Resources;

use App\Filament\GoodCategoryFields;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Modules\Inventory\Filament\Resources\ReceiptResource\Pages\BatchReceipt;
use Modules\Inventory\Filament\Resources\ReceiptResource\Pages\ListReceipts;
use Modules\Inventory\Models\Receipt;
use Modules\Inventory\Models\Warehouse;
use Modules\Trade\Models\Good;

class ReceiptResource extends Resource
{
    protected static ?string $model = Receipt::class;

    protected static ?string $navigationLabel = 'Приход';

    protected static ?string $modelLabel = 'Приход';

    protected static ?string $breadcrumb = 'Приход';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static string|\UnitEnum|null $navigationGroup = 'Склад';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                GoodCategoryFields::select(),

                Select::make('item_id')
                    ->relationship('item', 'name', modifyQueryUsing: fn (Builder $query, Get $get): Builder => GoodCategoryFields::constrainGoods($query, $get))
                    ->label('Товар')
                    ->searchable()
                    ->preload()
                    ->reactive()
                    ->required()
                    ->afterStateUpdated(function ($state, Get $get, Set $set) {
                        if ($state) {
                            $item = Good::find($state);
                            if ($item) {
                                $set('cost', $item->cost);
                            }
                        } else {
                            $set('cost', null);
                        }
                    }),

                TextInput::make('amount')
                    ->label('Количество')
                    ->live(onBlur: true)
                    ->helperText(function (Get $get): ?string {
                        $itemId = $get('item_id');
                        $amount = (float) ($get('amount') ?? 0);
                        if (! $itemId || $amount <= 0) {
                            return null;
                        }
                        $units = Good::find($itemId)?->units_per_package;
                        if (! $units || $units < 1) {
                            return null;
                        }

                        return Good::formatPackageBreakdown($amount, $units);
                    })
                    ->required(),

                TextInput::make('cost')
                    ->label('Цена')
                    ->hint('(*Себестоимость)')
                    ->numeric()
                    ->suffix(fn (Get $get) => $get('item_id') ? Good::find($get('item_id'))->currency->name : '')
                    ->required(),

                Select::make('warehouse_id')
                    ->label('Склад')
                    ->default(Warehouse::MainId)
                    ->relationship('warehouse', 'name')
                    ->columnSpan(1)
                    ->required(),

                DatePicker::make('date')
                    ->label('Дата создания')
                    ->required()
                    ->default(now()),

                Grid::make(1)
                    ->columnSpan(2)
                    ->schema([
                        Textarea::make('note')
                            ->label('Примечание'),
                    ]),
            ])
            ->columns(2);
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
            'batch' => BatchReceipt::route('/batch'),
            'batch-edit' => BatchReceipt::route('/{record}/batch-edit'),
        ];
    }
}
