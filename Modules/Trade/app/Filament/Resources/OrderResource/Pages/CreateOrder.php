<?php

namespace Modules\Trade\Filament\Resources\OrderResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\Repair\Models\Device;
use Modules\Trade\Filament\Resources\OrderResource\OrderResource;

class CreateOrder extends CreateRecord
{
    protected static string $resource = OrderResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->previousUrl ?? static::$resource::getUrl('index');
    }

    protected function afterCreate(): void
    {
        $this->syncOrderItemDevices();
    }

    protected function syncOrderItemDevices(): void
    {
        $formItems = array_values($this->data['items'] ?? []);

        foreach ($this->record->items()->orderBy('id')->get() as $index => $orderItem) {
            $barcodes = $formItems[$index]['barcodes'] ?? '';

            if (empty($barcodes)) {
                continue;
            }

            $barcodeList = array_map('trim', explode(',', $barcodes));
            $barcodeList = array_filter($barcodeList);

            $deviceIds = [];
            foreach ($barcodeList as $barcode) {
                $device = Device::updateOrCreate(
                    ['barcode' => $barcode],
                    [
                        'factory_number' => $barcode,
                        'model_id' => $orderItem->item_id,
                        'device_package_id' => null,
                    ]
                );
                $deviceIds[] = $device->id;
            }

            $orderItem->devices()->sync($deviceIds);
        }
    }
}
