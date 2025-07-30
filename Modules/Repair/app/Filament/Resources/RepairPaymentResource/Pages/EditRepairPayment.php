<?php

namespace Modules\Repair\Filament\Resources\RepairPaymentResource\Pages;

use Filament\Actions\DeleteAction;
use Modules\Repair\Filament\Resources\RepairPaymentResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditRepairPayment extends EditRecord
{
    protected static string $resource = RepairPaymentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
