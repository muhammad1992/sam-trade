<?php

namespace Modules\Trade\Filament\Resources\OrderResource\Pages;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\ViewRecord;
use Modules\Trade\Filament\Resources\OrderResource\OrderResource;

class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('edit')
                ->label('Изменить')
                ->icon('heroicon-o-pencil-square')
                ->color('warning')
                ->url(fn (): string => OrderResource::getUrl('barcode-edit', ['record' => $this->getRecord()])),
            DeleteAction::make(),
        ];
    }
}
