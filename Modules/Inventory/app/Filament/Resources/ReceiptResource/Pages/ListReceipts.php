<?php

namespace Modules\Inventory\Filament\Resources\ReceiptResource\Pages;

use Modules\Inventory\Filament\Resources\ReceiptResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use pxlrbt\FilamentExcel\Actions\Pages\ExportAction;
use pxlrbt\FilamentExcel\Exports\ExcelExport;

class ListReceipts extends ListRecords
{
    protected static string $resource = ReceiptResource::class;

    protected static ?string $title = 'Приходи';

    protected function getHeaderActions(): array
    {
        return [
            ExportAction::make()->exports([
                ExcelExport::make('table')->fromTable(),
            ])->color('success'),
            Actions\CreateAction::make(),
        ];
    }
}
