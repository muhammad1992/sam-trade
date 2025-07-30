<?php

namespace Modules\Repair\Filament\Resources\RepairPaymentResource\Pages;

use Filament\Actions\CreateAction;
use Modules\Repair\Filament\Resources\RepairPaymentResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use pxlrbt\FilamentExcel\Actions\Pages\ExportAction;
use pxlrbt\FilamentExcel\Exports\ExcelExport;

class ListRepairPayments extends ListRecords
{
    protected static string $resource = RepairPaymentResource::class;

    protected static ?string $title = "Платежи за ремонт";

    protected function getHeaderActions(): array
    {
        return [
            ExportAction::make()->exports([
                ExcelExport::make('table')->fromTable(),
            ])->color('success'),
            CreateAction::make()->createAnother(false),
        ];
    }
}
