<?php

namespace Modules\Trade\Filament\Resources\OrderResource\Pages;

use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Log;
use Modules\Repair\Models\Device;
use Modules\Trade\Filament\Resources\OrderResource\OrderResource;

class EditOrder extends EditRecord
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make()->color('info'),
            DeleteAction::make(),
        ];
    }

    public function getRelationManagers(): array
    {
        return [];
    }

    protected function afterSave(): void
    {
        $this->syncOrderItemDevices();
    }

    protected function syncOrderItemDevices(): void
    {
        Log::info('SYNC DEBUG', ['raw_items' => $this->data['items'] ?? 'EMPTY']);
        $formItems = array_values($this->data['items'] ?? []);

        foreach ($this->record->items()->orderBy('id')->get() as $index => $orderItem) {
            $barcodes = $formItems[$index]['barcodes'] ?? '';

            if (empty($barcodes)) {
                $orderItem->devices()->detach();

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
