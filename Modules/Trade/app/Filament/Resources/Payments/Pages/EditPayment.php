<?php

namespace Modules\Trade\Filament\Resources\Payments\Pages;

use App\Filament\Concerns\RedirectsToIndex;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Modules\Trade\Filament\Resources\Payments\PaymentResource;

class EditPayment extends EditRecord
{
    use RedirectsToIndex;

    protected static string $resource = PaymentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
