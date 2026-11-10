<?php

namespace Modules\Trade\Filament\Resources\StockConfirmationResource\Pages;

use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Trade\Export\StockConfirmationExport;
use Modules\Trade\Filament\Resources\StockConfirmationResource\StockConfirmationResource;
use Modules\Trade\Models\StockConfirmation;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ViewStockConfirmation extends ViewRecord
{
    protected static string $resource = StockConfirmationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportExcel')
                ->label('Экспорт в Excel')
                ->icon('heroicon-o-arrow-down-tray')
                ->authorize(fn (StockConfirmation $record): bool => StockConfirmationResource::canView($record))
                ->action(function (StockConfirmation $record): BinaryFileResponse {
                    StockConfirmationResource::authorizeView($record);

                    return Excel::download(
                        new StockConfirmationExport($record),
                        'inventory_'.$record->id.'.xlsx',
                    );
                }),
        ];
    }
}
