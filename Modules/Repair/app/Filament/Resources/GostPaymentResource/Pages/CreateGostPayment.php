<?php

namespace Modules\Repair\Filament\Resources\GostPaymentResource\Pages;

use App\Filament\Concerns\RedirectsToIndex;
use Filament\Resources\Pages\CreateRecord;
use Modules\Repair\Filament\Resources\GostPaymentResource;

class CreateGostPayment extends CreateRecord
{
    use RedirectsToIndex;

    protected static string $resource = GostPaymentResource::class;

    protected function getHeaderActions(): array
    {
        return [

        ];
    }
}
