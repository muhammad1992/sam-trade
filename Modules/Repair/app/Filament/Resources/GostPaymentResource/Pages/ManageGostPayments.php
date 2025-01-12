<?php

namespace Modules\Repair\Filament\Resources\GostPaymentResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Resources\Pages\ManageRecords;
use Modules\Repair\Filament\Resources\GostPaymentResource;

class ManageGostPayments extends ManageRecords
{
    protected static string $resource = GostPaymentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
