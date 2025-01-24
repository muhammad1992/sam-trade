<?php

namespace Modules\Repair\Filament\Resources\DoneRemontResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Resources\Pages\ManageRecords;
use Modules\Repair\Filament\Resources\ContractResource;
use Modules\Repair\Filament\Resources\DoneRemontResource;
use pxlrbt\FilamentExcel\Actions\Pages\ExportAction;
use pxlrbt\FilamentExcel\Exports\ExcelExport;

class ManageDoneRemont extends ManageRecords
{
    protected static string $resource = DoneRemontResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ExportAction::make()->exports([
                ExcelExport::make('table')->fromTable(),
            ])->color('success'),
        ];
    }

    public function getBreadcrumbs(): array
    {
        return [
            'Ремонт',
            'Готовые устройства'
        ];
    }
}
