<?php

namespace Modules\Inventory\Filament\Resources\ReceiptResource\Pages;

use Filament\Actions\DeleteAction;
use Modules\Inventory\Filament\Resources\ReceiptResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditReceipt extends EditRecord
{
    protected static string $resource = ReceiptResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
