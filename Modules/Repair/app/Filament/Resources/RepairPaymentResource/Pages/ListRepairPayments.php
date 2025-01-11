<?php

namespace Modules\Repair\Filament\Resources\RepairPaymentResource\Pages;

use Modules\Repair\Filament\Resources\RepairPaymentResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListRepairPayments extends ListRecords
{
    protected static string $resource = RepairPaymentResource::class;

    protected static ?string $title = "Платежи за ремонт";

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->createAnother(false),
        ];
    }
}
