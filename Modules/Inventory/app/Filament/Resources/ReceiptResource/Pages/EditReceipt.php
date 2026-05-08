<?php

namespace Modules\Inventory\Filament\Resources\ReceiptResource\Pages;

use App\Filament\Concerns\RedirectsToIndex;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Modules\Inventory\Filament\Resources\ReceiptResource;

class EditReceipt extends EditRecord
{
    use RedirectsToIndex;

    protected static string $resource = ReceiptResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
