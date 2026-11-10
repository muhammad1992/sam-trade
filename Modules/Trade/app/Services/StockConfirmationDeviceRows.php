<?php

namespace Modules\Trade\Services;

use Illuminate\Support\Collection;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Models\DevicePackage;
use Modules\Trade\Models\Good;
use Modules\Trade\Models\StockConfirmation;
use Modules\Trade\Models\StockConfirmationDevice;

class StockConfirmationDeviceRows
{
    /** @return list<array{barcode: string, factory_number: string, model: string, package: string, status: string}> */
    public function handle(StockConfirmation $record): array
    {
        $record->loadMissing('devices');

        return $this->forDevices($record->devices);
    }

    /**
     * @param  Collection<int, StockConfirmationDevice>  $devices
     * @return list<array{barcode: string, factory_number: string, model: string, package: string, status: string}>
     */
    public function forDevices(Collection $devices): array
    {
        $models = Good::query()->whereIn('id', $devices->pluck('snapshot.model_id')->filter())->pluck('name', 'id');
        $packages = DevicePackage::query()->whereIn('id', $devices->pluck('snapshot.device_package_id')->filter())->pluck('barcode', 'id');

        return $devices->map(function (StockConfirmationDevice $row) use ($models, $packages): array {
            $snapshot = $row->snapshot ?? [];

            return [
                'barcode' => $snapshot['barcode'] ?? '—',
                'factory_number' => $snapshot['factory_number'] ?? '—',
                'model' => $models->get($snapshot['model_id'] ?? null) ?? (string) ($snapshot['model_id'] ?? '—'),
                'package' => $packages->get($snapshot['device_package_id'] ?? null) ?? (isset($snapshot['device_package_id']) ? (string) $snapshot['device_package_id'] : 'Без коробки'),
                'status' => isset($snapshot['status']) ? (DeviceStatusEnum::tryFrom((int) $snapshot['status'])?->label() ?? '—') : '—',
            ];
        })->values()->all();
    }
}
