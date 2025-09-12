<?php

namespace Modules\Inventory\Filament\Resources\WarehouseTransferResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Modules\Inventory\Filament\Resources\WarehouseTransferResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use pxlrbt\FilamentExcel\Actions\ExportAction;
use pxlrbt\FilamentExcel\Exports\ExcelExport;

class ListWarehouseTransfers extends ListRecords
{
    protected static string $resource = WarehouseTransferResource::class;

    protected static ?string $title = 'Складские перевозки';

    protected function getHeaderActions(): array
    {
        return [
            ExportAction::make()->exports([
                ExcelExport::make('table')->fromTable(),
            ])->color('success'),
            CreateAction::make()
                ->using(function (array $data, string $model): ?Model {
                    $from = $data['from_warehouse_id'] ?? null;
                    $to = $data['to_warehouse_id'] ?? null;
                    $note = $data['note'] ?? '';
                    $date = $data['date'] ?? '';

                    foreach ($data['items'] as $item) {
                        $data['from_warehouse_id'] = $from;
                        $data['to_warehouse_id'] = $to;
                        $data['note'] = $note;
                        $data['date'] = $date;
                        $data['item_id'] = $item['item_id'];
                        $data['amount'] = $item['amount'];

//                        $ostatka = $this->calculateOstatka($item['item_id'], $from);
//                        if ($item['amount'] > $ostatka) {
//                            Notification::make()
//                                ->title('Xatolik!')
//                                ->body($item['item_id']." Qoldiq: $ostatka. Bu qiymatdan ortiqcha kiritib bo'lmaydi.")
//                                ->warning()
//                                ->send();
//                            return null;
//                        }
                        $res = $model::create($data);
                    }
                    return $res ?? new $model();

                })
        ];
    }

//    public function calculateOstatka($itemId, $fromWarehouseId)
//    {
//        $receipts = DB::table('receipts')
//            ->where('warehouse_id', $fromWarehouseId)
//            ->where('item_id', $itemId)
//            ->sum('amount');
//
//        $outflows = DB::table('outflow')
//            ->where('warehouse_id', $fromWarehouseId)
//            ->where('item_id', $itemId)
//            ->sum('amount');
//
//        $transfers = DB::table('warehouse_transfers')
//            ->where('from_warehouse_id', $fromWarehouseId)
//            ->where('item_id', $itemId)
//            ->sum('amount');
//
//        return $receipts - $outflows - $transfers; // Umumiy ostatka miqdori
//    }
}
