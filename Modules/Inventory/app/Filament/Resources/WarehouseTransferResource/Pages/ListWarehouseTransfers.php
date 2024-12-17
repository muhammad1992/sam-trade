<?php

namespace Modules\Inventory\Filament\Resources\WarehouseTransferResource\Pages;

use Illuminate\Database\Eloquent\Model;
use Modules\Inventory\Filament\Resources\WarehouseTransferResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListWarehouseTransfers extends ListRecords
{
    protected static string $resource = WarehouseTransferResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->using(function (array $data, string $model): Model {
                    [$from, $to] = explode('-', $data['warehouse_transfer']);
                    $note = $data['note'] ?? '';
                    $date = $data['date'] ?? '';
                    foreach ($data['items'] as $item) {
                        $data['from_warehouse_id'] = $from;
                        $data['to_warehouse_id'] = $to;
                        $data['note'] = $note;
                        $data['date'] = $date;
                        $data['item_id'] = $item['item_id'];
                        $data['amount'] = $item['amount'];
                        $res = $model::create($data);
                    }
                    return $res;

                })
        ];
    }
}
