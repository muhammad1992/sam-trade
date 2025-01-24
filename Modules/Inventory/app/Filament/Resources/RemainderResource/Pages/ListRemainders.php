<?php

namespace Modules\Inventory\Filament\Resources\RemainderResource\Pages;

use Modules\Inventory\Filament\Resources\RemainderResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use pxlrbt\FilamentExcel\Actions\Pages\ExportAction;
use pxlrbt\FilamentExcel\Exports\ExcelExport;

class ListRemainders extends ListRecords
{
    protected static string $resource = RemainderResource::class;

    protected static ?string $title = 'Остаток';

    protected function getHeaderActions(): array
    {
        return [
            ExportAction::make()->exports([
                ExcelExport::make('table')->fromTable(),
            ])->color('success'),
//            Actions\CreateAction::make(),
        ];
    }
}
