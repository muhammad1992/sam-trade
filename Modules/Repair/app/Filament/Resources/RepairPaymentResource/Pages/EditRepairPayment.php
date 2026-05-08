<?php

namespace Modules\Repair\Filament\Resources\RepairPaymentResource\Pages;

use App\Filament\Concerns\RedirectsToIndex;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Modules\Repair\Filament\Resources\RepairPaymentResource;

class EditRepairPayment extends EditRecord
{
    use RedirectsToIndex;

    protected static string $resource = RepairPaymentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
