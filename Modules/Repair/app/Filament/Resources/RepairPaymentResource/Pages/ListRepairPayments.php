<?php

namespace Modules\Repair\Filament\Resources\RepairPaymentResource\Pages;

use Modules\Repair\Filament\Resources\RepairPaymentResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListRepairPayments extends ListRecords
{
    protected static string $resource = RepairPaymentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
