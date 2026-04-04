<?php

namespace Modules\Inventory\Filament\Resources\ReceiptResource\Pages;

use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Modules\Inventory\Filament\Resources\ReceiptResource;
use pxlrbt\FilamentExcel\Actions\Pages\ExportAction;
use pxlrbt\FilamentExcel\Exports\ExcelExport;

class ListReceipts extends ListRecords
{
    protected static string $resource = ReceiptResource::class;

    protected static ?string $title = 'Приход';

    protected function getHeaderActions(): array
    {
        return [
            ExportAction::make()->exports([
                ExcelExport::make('table')->fromTable(),
            ])->color('success'),
            Action::make('batch_receipt')
                ->label('Партийный приход')
                ->icon('heroicon-o-qr-code')
                ->color('info')
                ->url(ReceiptResource::getUrl('batch')),
            CreateAction::make(),
        ];
    }
}
