<?php

namespace Modules\Inventory\Filament\Resources\OutFlowResource\Pages;

use Modules\Inventory\Filament\Resources\OutFlowResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use pxlrbt\FilamentExcel\Actions\Pages\ExportAction;
use pxlrbt\FilamentExcel\Exports\ExcelExport;

class ListOutFlows extends ListRecords
{
    protected static string $resource = OutFlowResource::class;

    protected static ?string $title = 'Расходы';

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
