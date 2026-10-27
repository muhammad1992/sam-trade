<?php

namespace Modules\Trade\Import;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\DevicePackage;
use Modules\Trade\Services\DeviceModelResolver;
use Modules\Trade\Services\DeviceStatusService;

class DevicePackageImport implements ToCollection, WithChunkReading
{
    public function __construct(
        private readonly DeviceModelResolver $deviceModelResolver,
        private readonly DeviceStatusService $statuses,
        private readonly DevicePackageSpreadsheet $spreadsheet,
    ) {}

    public function import(string $filePath): void
    {
        if (strtolower(pathinfo($filePath, PATHINFO_EXTENSION)) === 'xls') {
            Excel::import($this, $filePath);

            return;
        }

        $rows = [];

        foreach ($this->spreadsheet->rows($filePath) as $row) {
            $rows[] = $row;

            if (count($rows) === $this->chunkSize()) {
                $this->collection(collect($rows));
                $rows = [];
            }
        }

        if ($rows !== []) {
            $this->collection(collect($rows));
        }
    }

    public function collection(Collection $rows): void
    {
        DB::transaction(function () use ($rows) {
            foreach ($rows as $row) {
                $containerNumber = trim((string) ($row[0] ?? '')); // A — konteyner raqami
                $deviceBarcode = trim((string) ($row[2] ?? ''));    // C — ESN (device barcode)
                $boxBarcode = trim((string) ($row[3] ?? ''));       // D — package barcode

                if (empty($boxBarcode) || empty($deviceBarcode)) {
                    continue;
                }

                $existingDevice = Device::query()->where('barcode', $deviceBarcode)->lockForUpdate()->first();
                $modelId = $existingDevice?->model_id ?? $this->deviceModelResolver->detectModelId($deviceBarcode);

                if ($modelId === null) {
                    continue;
                }

                $package = DevicePackage::firstOrCreate([
                    'barcode' => $boxBarcode,
                ], [
                    'model_id' => $modelId,
                    'container_number' => $containerNumber ?: null,
                ]);

                if (! empty($containerNumber) && $package->container_number !== $containerNumber) {
                    $package->update(['container_number' => $containerNumber]);
                }

                if ((int) $package->model_id !== (int) $modelId) {
                    throw ValidationException::withMessages(['file' => "Устройство {$deviceBarcode} относится к другому товару, чем коробка {$boxBarcode}."]);
                }

                $device = $this->statuses->register($deviceBarcode, $modelId);

                if ($device->device_package_id !== null && $device->device_package_id !== $package->id) {
                    throw ValidationException::withMessages(['file' => "Устройство {$deviceBarcode} уже находится в другой коробке."]);
                }

                if ($device->device_package_id === null) {
                    $this->statuses->recordPlacement($device, $package, 'import:'.Str::uuid(), $package->id);
                }
            }
        });
    }

    public function chunkSize(): int
    {
        return 500;
    }
}
