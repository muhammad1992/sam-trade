<?php

namespace Modules\Repair\Filament\Resources\GostPaymentResource\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Modules\Repair\Filament\Resources\GostPaymentResource;

class EditGostPayment extends EditRecord
{
    protected static string $resource = GostPaymentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
