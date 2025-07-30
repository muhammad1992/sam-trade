<?php

namespace Modules\Inventory\Filament\Resources;

use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Schemas\Components\Utilities\Get;
use Modules\Repair\Models\Item;
use Modules\Inventory\Filament\Resources\RemainderResource\Pages\ListRemainders;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Support\Facades\DB;
use Modules\Inventory\Filament\Resources\RemainderResource\Pages;
use Modules\Inventory\Filament\Resources\RemainderResource\RelationManagers;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Modules\Inventory\Models\Warehouse;
use Modules\Repair\Models\DeviceType;

class RemainderResource extends Resource
{
    protected static ?string $model = Warehouse::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $navigationLabel = "Остаток1";
    protected static ?string $breadcrumb = 'Остаток1';
    protected static ?string $label = 'Остаток1';

    protected static string | \UnitEnum | null $navigationGroup = 'Склад';

    protected static bool $shouldRegisterNavigation = false;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                //
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
//            ->query(function (Builder $query) {
//
//            })
            ->columns([
                TextColumn::make('warehouse_name')
                    ->label('Название филиала'),
                TextColumn::make('type_name')
                    ->label('Тип устройства'),
                TextColumn::make('item_name')
                    ->label('Запчасть'),
                TextColumn::make('prixod')
                    ->label('Приход')
                    ->summarize(Sum::make()->label('Общий')),
                TextColumn::make('olib_kelindi')
                    ->label('Это было принесено')
                    ->summarize(Sum::make()->label('Общий')),
                TextColumn::make('olib_ketildi')
                    ->label('Забрали')
                    ->summarize(Sum::make()->label('Общий')),
                TextColumn::make('sotildi')
                    ->label('Распроданный')
                    ->summarize(Sum::make()->label('Общий')),
                TextColumn::make('remont_tugagan')
                    ->label('Отремонтированный')
                    ->summarize(Sum::make()->label('Общий')),
                TextColumn::make('ostatka')
                    ->label('Остатка')
                    ->summarize(Sum::make()->label('Общий')),
            ])
            ->defaultSort('id')
            ->filters([
                SelectFilter::make('id')
                    ->options(Warehouse::all()->pluck('name', 'id'))
                    ->label('Склад или офис')
                    ->query(function ($query, $data) {
                        if ($data['value']) {
                            $query->where('id', $data['value']);
                        }
                    }),
                Filter::make('type_item')
                    ->schema([
                        Select::make('type_id')
                            ->label('Тип устройства')
                            ->searchable()
                            ->options(DeviceType::all()->pluck('name', 'id'))
                            ->reactive()
                            ->afterStateUpdated(fn($state, callable $set) => $set('item_id', null)),

                        Select::make('item_id')
                            ->label('Запчасть')
                            ->searchable()
                            ->optionsLimit(200)
                            ->options(function (Get $get) {
                                $typeId = $get('type_id');
                                if ($typeId) {
                                    return Item::where('type_id', $typeId)->pluck('name', 'id');
                                }
                                return [];
                            })
                    ])->columns(2)
                    ->query(function ($query, $data) {
                        if ($data['type_id'] && !$data['item_id']) {
                            $query->where('type_id', $data['type_id']);
                        }
                        if ($data['item_id']) {
                            $query->where('type_id', $data['type_id'])->where('item_id', $data['item_id']);
                        }
                    })], FiltersLayout::AboveContent)
            ->persistSortInSession(false)
            ->filtersFormColumns(2)
            ->recordActions([
                //
            ])
            ->toolbarActions([
                //
            ]);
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
            'index' => ListRemainders::route('/'),
//            'create' => Pages\CreateRemainder::route('/create'),
//            'edit' => Pages\EditRemainder::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        $receiptsTotal = DB::table('receipts')
            ->select('warehouse_id', 'item_id', DB::raw('SUM(amount) as total_received'))
            ->groupBy('warehouse_id', 'item_id');

        $transfersInTotal = DB::table('warehouse_transfers')
            ->select('to_warehouse_id as warehouse_id', 'item_id', DB::raw('SUM(amount) as total_transferred_in'))
            ->groupBy('to_warehouse_id', 'item_id');

        $transfersOutTotal = DB::table('warehouse_transfers')
            ->select('from_warehouse_id as warehouse_id', 'item_id', DB::raw('SUM(amount) as total_transferred_out'))
            ->groupBy('from_warehouse_id', 'item_id');

        $outflowTotal = DB::table('outflow')
            ->select('warehouse_id', 'item_id', DB::raw('SUM(amount) as total_outflow'))
            ->groupBy('warehouse_id', 'item_id');

        $repairUsedTotal = DB::table('repair_used_parts')
            ->select('warehouse_id', 'part_id as item_id', DB::raw('SUM(amount) as total_used'))
            ->join('repairs as rp', 'rp.id','=','repair_used_parts.repair_id')
            ->whereNotNull('rp.repaired_at')
            ->groupBy('warehouse_id', 'part_id');

        $ostatkaQuery = DB::table('warehouses as w')
            ->join('goods as i', DB::raw('1'), '=', DB::raw('1'))
            ->join('device_types as dt', 'dt.id','=','i.type_id')
            ->leftJoinSub($receiptsTotal, 'rt', function ($join) {
                $join->on('w.id', '=', 'rt.warehouse_id')
                    ->on('i.id', '=', 'rt.item_id');
            })
            ->leftJoinSub($transfersInTotal, 'ti', function ($join) {
                $join->on('w.id', '=', 'ti.warehouse_id')
                    ->on('i.id', '=', 'ti.item_id');
            })
            ->leftJoinSub($transfersOutTotal, 'tout', function ($join) {
                $join->on('w.id', '=', 'tout.warehouse_id')
                    ->on('i.id', '=', 'tout.item_id');
            })
            ->leftJoinSub($outflowTotal, 'ot', function ($join) {
                $join->on('w.id', '=', 'ot.warehouse_id')
                    ->on('i.id', '=', 'ot.item_id');
            })
            ->leftJoinSub($repairUsedTotal, 'rut', function ($join) {
                $join->on('w.id', '=', 'rut.warehouse_id')
                    ->on('i.id', '=', 'rut.item_id');
            })
            ->select(
                'w.id',
                'w.name as warehouse_name',
                'dt.id as type_id',
                'dt.name as type_name',
                'i.name as item_name',
                'i.id as item_id',
                DB::raw('COALESCE(rt.total_received, 0) as prixod'),
                DB::raw('COALESCE(ti.total_transferred_in, 0) as olib_kelindi'),
                DB::raw('COALESCE(tout.total_transferred_out, 0) as olib_ketildi'),
                DB::raw('COALESCE(ot.total_outflow, 0) as sotildi'),
                DB::raw('COALESCE(rut.total_used, 0) as remont_tugagan'),
                DB::raw('
                        COALESCE(rt.total_received, 0) +
                        COALESCE(ti.total_transferred_in, 0) -
                        COALESCE(tout.total_transferred_out, 0) -
                        COALESCE(ot.total_outflow, 0) -
                        COALESCE(rut.total_used, 0) as ostatka
                    ')
            )->where('i.status', 1);
        return Warehouse::query()->fromSub($ostatkaQuery, 'ostatka');
    }
}
