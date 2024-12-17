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
//                ->using(function (array $data, string $model): Model {
//                    dd($data);
//                    return $model::create($data);
//                })
        ];
    }
}
