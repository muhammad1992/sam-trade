<?php

namespace Modules\Trade\Filament\Resources\Payments\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\Trade\Filament\Resources\Payments\PaymentResource;

class CreatePayment extends CreateRecord
{
    protected static string $resource = PaymentResource::class;
}
