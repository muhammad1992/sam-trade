<?php

namespace Modules\Inventory\Filament\Pages;

use Carbon\Carbon;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Filament\Tables;
use Illuminate\Support\Facades\DB;
use Modules\Inventory\Models\OutFlow;
use Filament\Forms;
use Modules\Inventory\Models\Receipt;
use Modules\Inventory\Models\RepairUsedPart;
use Modules\Repair\Models\DevicePart;
use Modules\Repair\Models\DeviceType;

class Remainder extends Page implements HasTable
{
    use InteractsWithTable;
    use InteractsWithTable {
        table as traitTable;
    }
    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static string $view = 'inventory::filament.pages.remainder';

    protected static ?string $title = 'Ostatok';

//    protected function getTableQuery(): \Illuminate\Database\Eloquent\Builder
//    {
//        $modelAQuery = Receipt::query()->select([
//            DB::raw('"outflow"."id"::TEXT as id'),
//            'date',
//            'item_id as item_id',
//            'amount',
//            'note as note',
//            DB::raw("'outflow' as type"),
//        ]);
//
//        $modelBQuery = RepairUsedPart::query()
//            ->joinRelationship('repair')
//            ->whereNotNull('repairs.verification_date')
//            ->select([
//                DB::raw('("repairs"."id" || \'r\') as id'),
//                DB::raw('repairs.verification_date as date'),
//                'part_id as item_id',
//                'amount',
//                DB::raw('repairs.seal_number as note'),
//                DB::raw("'repair' as type"),
//            ]);
//
//        $modelCQuery = OutFlow::query()->select([
//            DB::raw('"outflow"."id"::TEXT as id'),
//            'date',
//            'item_id as item_id',
//            'amount',
//            'note as note',
//            DB::raw("'outflow' as type"),
//        ]);
//        $unionQuery = $modelAQuery->unionAll($modelBQuery);
////        $warehouseId = 1; // Ombor ID
////        $ostatka = DB::table('receipts')
////            ->select('receipts.item_id')
////            ->selectRaw('SUM(receipts.amount) as total_received')
////            ->leftJoin('outflow', function ($join) use ($warehouseId) {
////                $join->on('receipts.item_id', '=', 'outflow.item_id')
////                    ->where('outflow.warehouse_id', $warehouseId);
////            })
////            ->leftJoin('repair_used_parts', function ($join) {
////                $join->on('receipts.item_id', '=', 'repair_used_parts.part_id')
////                    ->join('repairs', 'repair_used_parts.repair_id', '=', 'repairs.id')
////                    ->whereNotNull('repairs.verification_date');
////            })
////            ->where('receipts.warehouse_id', $warehouseId)
////            ->groupBy('receipts.item_id')
////            ->selectRaw('COALESCE(SUM(receipts.amount), 0)
////                 - COALESCE(SUM(outflow.amount), 0)
////                 - COALESCE(SUM(repair_used_parts.amount), 0) as ostatka')
////            ->get();
//
////        $query = OutFlow::query();
//        return $ostatka;
//    }

    protected function getTableColumns(): array
    {
        return [
            TextColumn::make('date')->label('date')->date('d.m.Y'),

            TextColumn::make('warehouse.name')
                ->label('warehouse')
                ->wrap()
                ->searchable()
                ->sortable(),
            TextColumn::make('item.type.name')
                ->label('type')
                ->wrap()
                ->searchable()
                ->sortable(),

            TextColumn::make('item.name')
                ->label('zapchast')
                ->wrap()
                ->searchable()
                ->sortable(),

            TextColumn::make('amount')
                ->label('amount')
                ->wrap()
//                    ->summarize(Sum::make()->label('Jami')->numeric())
                ->sortable(),

        ];
    }
    public function getTableFilters(): array
    {
        return [
            Filter::make('type_item')
                ->form([
                    Select::make('type_id')
                        ->label('type')
                        ->searchable()
                        ->options(DeviceType::all()->pluck('name', 'id'))
                        ->reactive()
                        ->afterStateUpdated(fn($state, callable $set) => $set('item_id', null)),

                    Select::make('item_id')
                        ->label('zapchast')
                        ->searchable()
                        ->optionsLimit(200)
                        ->options(function (Forms\Get $get) {
                            $typeId = $get('type_id');
                            if ($typeId) {
                                return DevicePart::where('type_id', $typeId)->pluck('name', 'id');
                            }
                            return [];
                        })
                ])->columns(2)
                ->query(function ($query, $data) {
                    if ($data['type_id']) {
                        $query->whereHas('item', function ($q) use ($data) {
                            $q->where('type_id', $data['type_id']);
                        });
                    }
                    if ($data['type_id'] && $data['item_id']) {
                        $query->where('item_id', $data['item_id']);
                    }
                }),
//                Filter::make('date')
//                    ->form([
//                        DatePicker::make('date')
//                            ->default(Carbon::today())
//                            ->locale('uz'),
//                    ])->query(function ($query, array $data) {
//                        return $query->where('date', $data);
//                    })->columns(2)
        ];
    }
    public function table(Table $table): Table
    {
        return $this->traitTable($table)->filters($this->getTableFilters(), Tables\Enums\FiltersLayout::AboveContent)->filtersFormColumns(2);
    }
}
