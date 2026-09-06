<?php

namespace Modules\Trade\Livewire;

use Ijpatricio\Mingle\Concerns\InteractsWithMingles;
use Ijpatricio\Mingle\Contracts\HasMingles;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\DevicePackage;
use Modules\Trade\Models\Good;
use Modules\Trade\Services\StockConfirmationService;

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
        $package = empty($data['package_id']) ? null : DevicePackage::query()->findOrFail($data['package_id']);
        Gate::authorize($package === null ? 'create' : 'update', $package ?? DevicePackage::class);

        try {
            Validator::make($data, [
                'model_id' => ['required', 'integer', 'exists:goods,id'],
                'barcode' => ['required', 'string', 'starts_with:C', 'max:255'],
                'container_number' => ['nullable', 'string', 'max:255'],
                'note' => ['nullable', 'string', 'max:2000'],
                'request_key' => ['nullable', 'uuid'],
                'devices' => ['present', 'array', 'max:1000'],
                'devices.*.barcode' => ['required', 'string', 'max:255'],
                'devices.*.factory_number' => ['nullable', 'string', 'max:255'],
            ])->validate();

            return DB::transaction(function () use ($data, $package): array {
                $modelId = (int) $data['model_id'];
                $barcodes = array_map(static fn (array $device): string => trim($device['barcode']), $data['devices']);
                $existingDevices = Device::query()->whereIn('barcode', $barcodes)->orderBy('id')->lockForUpdate()->get();

                foreach ($existingDevices as $device) {
                    if ((int) $device->model_id !== $modelId) {
                        return ['success' => false, 'message' => "Устройство $device->barcode относится к другому товару"];
                    }
                }

                foreach ($data['devices'] as $deviceData) {
                    if (isset($deviceData['factory_number']) && trim($deviceData['factory_number']) !== trim($deviceData['barcode'])) {
                        throw ValidationException::withMessages(['devices' => 'Заводской номер должен совпадать со штрихкодом.']);
                    }
                }

                if ($package !== null) {
                    $package = DevicePackage::query()->lockForUpdate()->findOrFail($package->id);

                    if ((int) $package->model_id !== $modelId && $package->devices()->exists()) {
                        throw ValidationException::withMessages(['model_id' => 'Товар непустой коробки меняется документом «Замена модуля».']);
                    }
                }

                $attributes = [
                    'model_id' => $modelId,
                    'barcode' => trim($data['barcode']),
                    'container_number' => $data['container_number'] ?? null,
                    'note' => $data['note'] ?? null,
                ];

                if ($package === null) {
                    $package = DevicePackage::query()->create($attributes);
                } else {
                    $package->update($attributes);
                }

                $result = $barcodes === [] ? null : app(StockConfirmationService::class)->save([
                    'request_key' => $data['request_key'] ?? (string) Str::uuid(),
                    'package_barcode' => $package->barcode,
                    'barcodes' => $barcodes,
                    'note' => $data['note'] ?? null,
                ], auth()->user());

                return [
                    'success' => true,
                    'message' => empty($data['package_id']) ? 'Коробка создана!' : 'Коробка обновлена!',
                    'confirmation' => $result,
                ];
            }, 3);
        } catch (ValidationException $exception) {
            return ['success' => false, 'message' => collect($exception->errors())->flatten()->implode(' ')];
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
