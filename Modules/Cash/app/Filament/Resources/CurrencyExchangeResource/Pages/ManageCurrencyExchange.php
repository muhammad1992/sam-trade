<?php

namespace Modules\Cash\Filament\Resources\CurrencyExchangeResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Modules\Cash\Filament\Resources\CurrencyExchangeResource;
use pxlrbt\FilamentExcel\Actions\Pages\ExportAction;
use pxlrbt\FilamentExcel\Exports\ExcelExport;

class ManageCurrencyExchange extends ManageRecords
{
    protected static string $resource = CurrencyExchangeResource::class;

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
            'Обмен Валют'
        ];
    }
}
