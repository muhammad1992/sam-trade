<?php

namespace Modules\Repair\Filament\Resources\DefectOptionsResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Modules\Repair\Filament\Resources\DefectOptionsResource;
use pxlrbt\FilamentExcel\Actions\Pages\ExportAction;
use pxlrbt\FilamentExcel\Exports\ExcelExport;

class ListDefectOptions extends ListRecords
{
    protected static string $resource = DefectOptionsResource::class;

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
