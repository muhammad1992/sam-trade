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

    /**
     * Sotuv oynasidan kiritilgan to'lovda customer_id bo'sh bo'ladi; formaga sotuvning mijozi qo'yiladi,
     * aks holda mijozni tanlash sotuv bog'lanishini tozalab yuboradi.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['customer_id'] ??= $this->getRecord()->order?->customer_id;

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
