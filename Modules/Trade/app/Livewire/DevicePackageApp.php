<?php

namespace Modules\Trade\Livewire;

use Ijpatricio\Mingle\Concerns\InteractsWithMingles;
use Ijpatricio\Mingle\Contracts\HasMingles;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\DevicePackage;
use Modules\Trade\Models\Good;

class DevicePackageApp extends Component implements HasMingles
{
    use InteractsWithMingles;

    public ?int $packageId = null;

    public function component(): string
    {
        return 'Modules/Trade/resources/js/DevicePackageApp/index.js';
    }

    public function mingleData(): array
    {
        $packageData = null;
        if ($this->packageId) {
            $packageData = $this->loadPackage($this->packageId);
        }

        return [
            'goods' => Good::query()->with('currency')->orderBy('sort_order')->get()->map(fn (Good $g) => [
                'id' => $g->id,
                'name' => $g->name,
            ])->toArray(),
            'packageId' => $this->packageId,
            'packageData' => $packageData,
        ];
    }

    public function save(array $data): array
    {
        if (empty($data['model_id'])) {
            return ['success' => false, 'message' => 'Выберите товар'];
        }

        if (empty($data['barcode'])) {
            return ['success' => false, 'message' => 'Введите штрих-код коробки'];
        }

        try {
            $conflict = DB::transaction(function () use ($data): ?array {
                $modelId = (int) $data['model_id'];
                $barcodes = collect($data['devices'] ?? [])
                    ->pluck('barcode')
                    ->filter()
                    ->unique()
                    ->values();
                /** @var Collection<string, Device> $existingDevices */
                $existingDevices = Device::query()
                    ->whereIn('barcode', $barcodes)
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('barcode');

                foreach ($existingDevices as $device) {
                    if ((int) $device->model_id !== $modelId) {
                        return [
                            'success' => false,
                            'message' => "Устройство $device->barcode относится к другому товару",
                        ];
                    }
                }

                if (! empty($data['package_id'])) {
                    // Edit
                    $package = DevicePackage::findOrFail($data['package_id']);
                    $package->update([
                        'model_id' => $modelId,
                        'barcode' => $data['barcode'],
                        'container_number' => $data['container_number'] ?? null,
                        'note' => $data['note'] ?? null,
                    ]);

                    // Eski devices lardan package_id ni olib tashlash
                    $package->devices()->update(['device_package_id' => null]);
                } else {
                    // Create
                    $package = DevicePackage::create([
                        'model_id' => $modelId,
                        'barcode' => $data['barcode'],
                        'container_number' => $data['container_number'] ?? null,
                        'note' => $data['note'] ?? null,
                    ]);
                }

                // Devices yaratish/yangilash
                foreach ($data['devices'] ?? [] as $deviceData) {
                    if (empty($deviceData['barcode'])) {
                        continue;
                    }

                    $device = $existingDevices->get($deviceData['barcode']);

                    if ($device === null) {
                        $device = Device::create([
                            'barcode' => $deviceData['barcode'],
                            'factory_number' => $deviceData['factory_number'] ?? $deviceData['barcode'],
                            'model_id' => $modelId,
                            'device_package_id' => $package->id,
                            'status' => DeviceStatusEnum::InStock,
                        ]);
                        $existingDevices->put($device->barcode, $device);

                        continue;
                    }

                    $device->update([
                        'factory_number' => $deviceData['factory_number'] ?? $deviceData['barcode'],
                        'device_package_id' => $package->id,
                        'status' => DeviceStatusEnum::InStock,
                    ]);
                }

                return null;
            });

            if ($conflict !== null) {
                return $conflict;
            }

            $message = ! empty($data['package_id']) ? 'Коробка обновлена!' : 'Коробка создана!';

            return ['success' => true, 'message' => $message];
        } catch (\Throwable $e) {
            return ['success' => false, 'message' => 'Ошибка: '.$e->getMessage()];
        }
    }

    private function loadPackage(int $packageId): ?array
    {
        $package = DevicePackage::with(['devices', 'good'])->find($packageId);

        if (! $package) {
            return null;
        }

        return [
            'id' => $package->id,
            'model_id' => $package->model_id,
            'barcode' => $package->barcode,
            'container_number' => $package->container_number,
            'note' => $package->note,
            'devices' => $package->devices->map(fn (Device $d) => [
                'barcode' => $d->barcode,
                'factory_number' => $d->factory_number,
            ])->toArray(),
        ];
    }
}
