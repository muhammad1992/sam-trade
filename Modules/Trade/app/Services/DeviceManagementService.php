<?php

namespace Modules\Trade\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\DevicePackage;

class DeviceManagementService
{
    public function __construct(private readonly DeviceStatusService $statuses) {}

    /** @param array<string, mixed> $data */
    public function create(array $data, DevicePackage $package): Device
    {
        Gate::authorize('create', Device::class);
        Gate::authorize('update', $package);

        return DB::transaction(function () use ($data, $package): Device {
            $barcode = trim($data['barcode']);

            if (Device::query()->where('barcode', $barcode)->exists()) {
                throw ValidationException::withMessages(['barcode' => 'Это устройство уже зарегистрировано.']);
            }

            $this->assertIdentity($barcode, $data['factory_number'] ?? $barcode);
            $modelId = (int) ($data['model_id'] ?? $package->model_id);
            $this->assertPackageModel($package, $modelId);
            $device = $this->statuses->register($barcode, $modelId);
            $this->statuses->recordPlacement($device, $device, 'placement:'.Str::uuid(), $package->id);
            $this->statuses->adjust(
                $device,
                DeviceStatusEnum::from((int) ($data['status'] ?? DeviceStatusEnum::InStock->value)),
                $device,
                'manual:'.Str::uuid(),
            );

            return $device->refresh();
        }, 3);
    }

    /** @param array<string, mixed> $data */
    public function update(Device $device, array $data): Device
    {
        Gate::authorize('update', $device);

        return DB::transaction(function () use ($device, $data): Device {
            $device = Device::query()->lockForUpdate()->findOrFail($device->id);
            $barcode = trim($data['barcode'] ?? $device->barcode);
            $this->assertIdentity($barcode, $data['factory_number'] ?? $device->factory_number);

            if ($barcode !== $device->barcode) {
                throw ValidationException::withMessages(['barcode' => 'Заводской номер зарегистрированного устройства нельзя изменить.']);
            }

            $modelId = (int) ($data['model_id'] ?? $device->model_id);

            if ($modelId !== $device->model_id) {
                if ($device->status !== DeviceStatusEnum::Pending) {
                    throw ValidationException::withMessages(['model_id' => 'Товар меняется документом «Замена модуля».']);
                }

                if ($device->package !== null) {
                    $this->assertPackageModel($device->package, $modelId);
                }

                $this->statuses->recordPlacement($device, $device, 'model:'.Str::uuid(), $device->device_package_id, $modelId);
            }

            if (array_key_exists('device_package_id', $data)) {
                $packageId = filled($data['device_package_id']) ? (int) $data['device_package_id'] : null;
                $currentPackageId = $device->device_package_id === null ? null : (int) $device->device_package_id;

                if ($packageId !== $currentPackageId) {
                    $this->statuses->moveToPackage($device, $packageId, 'placement:'.Str::uuid());
                }
            }

            $status = DeviceStatusEnum::from((int) ($data['status'] ?? $device->status->value));

            if ($status !== $device->status) {
                if ($status === DeviceStatusEnum::Sold) {
                    $this->statuses->recordInventorySale($device, 'manual-sale:'.Str::uuid());
                } else {
                    $this->statuses->adjust($device, $status, $device, 'manual:'.Str::uuid());
                }
            }

            return $device->refresh();
        }, 3);
    }

    private function assertIdentity(string $barcode, ?string $factoryNumber): void
    {
        if ($barcode === '' || $barcode !== trim($factoryNumber ?? '')) {
            throw ValidationException::withMessages(['factory_number' => 'Заводской номер должен совпадать со штрихкодом.']);
        }
    }

    private function assertPackageModel(DevicePackage $package, int $modelId): void
    {
        if ((int) $package->model_id !== $modelId) {
            throw ValidationException::withMessages(['model_id' => 'Устройство должно относиться к товару коробки.']);
        }
    }
}
