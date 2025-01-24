<?php

namespace Modules\Cash\Filament\Resources\CashboxTransferResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Modules\Cash\Filament\Resources\CashboxTransferResource;
use pxlrbt\FilamentExcel\Actions\Pages\ExportAction;
use pxlrbt\FilamentExcel\Exports\ExcelExport;

class ManageCashboxTransfer extends ManageRecords
{
    protected static string $resource = CashboxTransferResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ExportAction::make()->exports([
                ExcelExport::make('table')->fromTable(),
            ])->color('success'),
            CreateAction::make(),
        ];
    }

    public function getBreadcrumbs(): array
    {
        return [
            'Касса',
            'Переводы между кассами'
        ];
    }
}
