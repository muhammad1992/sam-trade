<?php

namespace Modules\Trade\Filament\Resources\Payments\Pages;

use App\Filament\Concerns\RedirectsToIndex;
use Filament\Resources\Pages\CreateRecord;
use Modules\Trade\Filament\Resources\Payments\PaymentResource;

class CreatePayment extends CreateRecord
{
    use RedirectsToIndex;

    protected static string $resource = PaymentResource::class;
}
