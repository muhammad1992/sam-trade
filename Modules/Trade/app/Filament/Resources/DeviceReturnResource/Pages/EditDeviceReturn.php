<?php

namespace Modules\Trade\Filament\Resources\DeviceReturnResource\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Modules\Trade\Filament\Resources\DeviceReturnResource\DeviceReturnResource;
use Modules\Trade\Services\DeviceReturnService;

class EditDeviceReturn extends EditRecord
{
    protected ?bool $hasDatabaseTransactions = true;

    protected static string $resource = DeviceReturnResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    /**
     * Barcode'larni bog'langan qurilmalardan to'ldiramiz (товар preview uchun).
     * Maydon edit'da disabled — qurilma to'plami o'zgarmaydi.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['barcodes'] = $this->record->devices()->pluck('barcode')->all();

        return $data;
    }

    /**
     * is_resellable o'zgargan bo'lishi mumkin — qurilma statuslarini qayta qo'llaymiz
     * (годен -> В наличии, брак -> Брак).
     */
    protected function afterSave(): void
    {
        app(DeviceReturnService::class)->applyDeviceStatuses($this->record);
    }
}
