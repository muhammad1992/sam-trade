<?php

namespace Modules\Inventory\Filament\Resources\RepairUsedPartResource\Pages;

use Filament\Actions\CreateAction;
use Modules\Inventory\Filament\Resources\RepairUsedPartResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use pxlrbt\FilamentExcel\Actions\Pages\ExportAction;
use pxlrbt\FilamentExcel\Exports\ExcelExport;

class ListRepairUsedParts extends ListRecords
{
    protected static string $resource = RepairUsedPartResource::class;

    protected static ?string $title = 'Ремонт б/у запчастей';

    protected function getHeaderActions(): array
    {
        return [
            ExportAction::make()->exports([
                ExcelExport::make('table')->fromTable(),
            ])->color('success'),
            CreateAction::make(),
        ];
    }
}
