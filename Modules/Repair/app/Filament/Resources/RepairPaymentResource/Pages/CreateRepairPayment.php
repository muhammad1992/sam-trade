<?php

namespace Modules\Repair\Filament\Resources\RepairPaymentResource\Pages;

use Modules\Repair\Filament\Resources\RepairPaymentResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateRepairPayment extends CreateRecord
{
    protected static string $resource = RepairPaymentResource::class;

    protected static bool $canCreateAnother = false;
}
