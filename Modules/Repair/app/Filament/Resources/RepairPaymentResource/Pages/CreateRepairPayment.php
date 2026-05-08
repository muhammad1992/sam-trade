<?php

namespace Modules\Repair\Filament\Resources\RepairPaymentResource\Pages;

use App\Filament\Concerns\RedirectsToIndex;
use Filament\Resources\Pages\CreateRecord;
use Modules\Repair\Filament\Resources\RepairPaymentResource;

class CreateRepairPayment extends CreateRecord
{
    use RedirectsToIndex;

    protected static string $resource = RepairPaymentResource::class;

    protected static bool $canCreateAnother = false;
}
