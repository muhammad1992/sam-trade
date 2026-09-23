<?php

namespace Modules\Inventory\Livewire;

use Ijpatricio\Mingle\Concerns\InteractsWithMingles;
use Ijpatricio\Mingle\Contracts\HasMingles;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Modules\Inventory\Models\Receipt;
use Modules\Inventory\Models\Warehouse;
use Modules\Trade\Livewire\Concerns\InteractsWithBarcodes;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\DevicePackage;
use Modules\Trade\Models\Good;
use Modules\Trade\Models\GoodCategory;
use Modules\Trade\Services\DeviceModelResolver;
use Modules\Trade\Services\DeviceStatusService;

class BatchReceiptApp extends Component implements HasMingles
{
    use InteractsWithBarcodes;
    use InteractsWithMingles;

    public ?int $receiptId = null;

    public function component(): string
    {
        return 'Modules/Inventory/resources/js/BatchReceiptApp/index.js';
    }

    public function mingleData(): array
    {
        $receiptData = null;
        if ($this->receiptId) {
            $receiptData = $this->loadReceipt($this->receiptId);
        }

        return [
            'categories' => GoodCategory::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'name'])->toArray(),
            'goods' => Good::query()->with(['currency', 'category'])->orderBy('sort_order')->get()->map(fn (Good $g) => [
                'id' => $g->id,
                'name' => $g->name,
                'category_id' => $g->category_id,
                'category_name' => $g->category?->name,
                'cost' => $g->cost,
                'currency' => $g->currency?->name ?? '',
                'units_per_package' => $g->units_per_package,
            ])->toArray(),
            'warehouses' => Warehouse::query()->get(['id', 'name'])->toArray(),
            'defaultWarehouseId' => Warehouse::MainId,
            'defaultDate' => now()->format('Y-m-d'),
            'receiptId' => $this->receiptId,
            'receiptData' => $receiptData,
        ];
    }

    protected function barcodeExportFilePrefix(): string
    {
        return 'receipt-barcodes';
    }

    public function scanBarcode(DeviceModelResolver $deviceModelResolver, string $barcode): array
    {
        // Katta "C" bilan boshlansa — DevicePackage (korobka)
        if (str_starts_with($barcode, 'C')) {
            return $this->scanPackageBarcode($barcode);
        }

        $device = Device::where('barcode', $barcode)->first();

        if ($device) {
            $good = Good::find($device->model_id);

            return [
                'found' => true,
                'device_id' => $device->id,
                'barcode' => $device->barcode,
                'factory_number' => $device->factory_number ?? '',
                'item_id' => $device->model_id,
                'item_name' => $good?->name ?? '',
                'cost' => $good?->cost ?? 0,
                'currency' => $good?->currency?->name ?? '',
            ];
        }

        $modelId = $deviceModelResolver->detectModelId($barcode);

        if ($modelId) {
            $good = Good::find($modelId);

            return [
                'found' => false,
                'barcode' => $barcode,
                'item_id' => $modelId,
                'item_name' => $good?->name ?? '',
                'cost' => $good?->cost ?? 0,
                'currency' => $good?->currency?->name ?? '',
            ];
        }

        return [
            'found' => false,
            'barcode' => $barcode,
        ];
    }

    private function scanPackageBarcode(string $barcode): array
    {
        $package = DevicePackage::with('devices')->where('barcode', $barcode)->first();

        if (! $package) {
            return ['found' => false, 'isPackage' => true, 'barcode' => $barcode];
        }

        $good = Good::find($package->model_id);
        $deviceBarcodes = $package->devices->pluck('barcode')->implode(', ');
        $deviceCount = $package->devices->count();

        return [
            'found' => true,
            'isPackage' => true,
            'item_id' => $package->model_id,
            'item_name' => $good?->name ?? '',
            'cost' => $good?->cost ?? 0,
            'currency' => $good?->currency?->name ?? '',
            'barcodes' => $deviceBarcodes,
            'amount' => $deviceCount ?: 1,
        ];
    }

    public function save(string $date, int $warehouseId, array $rows, ?int $receiptId = null, ?string $packageBarcode = null): array
    {
        try {
            Validator::make(compact('date', 'warehouseId', 'rows', 'packageBarcode'), [
                'date' => ['required', 'date'],
                'warehouseId' => ['required', 'integer', 'exists:warehouses,id'],
                'rows' => ['required', 'array', 'min:1'],
                'rows.*.item_id' => ['required', 'integer', 'exists:goods,id'],
                'rows.*.amount' => ['required', 'numeric', 'min:0'],
                'rows.*.cost' => ['nullable', 'numeric', 'min:0'],
                'rows.*.barcodes' => ['nullable', 'string'],
                'packageBarcode' => ['nullable', 'string', 'max:255'],
            ])->validate();

            DB::transaction(function () use ($date, $warehouseId, $rows, $receiptId, $packageBarcode): void {
                $receipt = $receiptId ? Receipt::query()->lockForUpdate()->findOrFail($receiptId) : null;
                $this->authorize($receipt ? 'update' : 'create', $receipt ?? Receipt::class);

                if ($receipt !== null && count($rows) !== 1) {
                    throw ValidationException::withMessages(['rows' => 'При редактировании прихода допускается одна строка товара.']);
                }

                $packageBarcode = trim($packageBarcode ?? '') ?: null;
                $modelIds = array_unique(array_column($rows, 'item_id'));

                if ($packageBarcode !== null && count($modelIds) !== 1) {
                    throw ValidationException::withMessages(['rows' => 'Коробка может содержать только один тип товара.']);
                }

                $allBarcodes = [];
                foreach ($rows as $index => &$row) {
                    $row['device_barcodes'] = $this->parseBarcodes($row['barcodes'] ?? '');

                    if (count($row['device_barcodes']) > (float) $row['amount']) {
                        throw ValidationException::withMessages(["rows.{$index}.amount" => 'Количество заводских номеров не может превышать количество товара.']);
                    }

                    if (array_intersect($allBarcodes, $row['device_barcodes']) !== []) {
                        throw ValidationException::withMessages(['rows' => 'Заводской номер указан в нескольких строках.']);
                    }

                    $allBarcodes = array_merge($allBarcodes, $row['device_barcodes']);
                }
                unset($row);

                $oldDeviceIds = $receipt?->activeDeviceIds() ?? [];
                Device::query()->whereIn('barcode', $allBarcodes)->orWhereIn('id', $oldDeviceIds)
                    ->orderBy('id')->lockForUpdate()->get();
                $deviceStatuses = app(DeviceStatusService::class);

                foreach ($rows as $row) {
                    $devices = [];
                    foreach ($row['device_barcodes'] as $barcode) {
                        $devices[] = $deviceStatuses->register($barcode, (int) $row['item_id']);
                    }
                    usort($devices, fn (Device $first, Device $second): int => $first->id <=> $second->id);

                    $attributes = [
                        'date' => $date,
                        'item_id' => $row['item_id'],
                        'warehouse_id' => $warehouseId,
                        'cost' => (float) ($row['cost'] ?? 0),
                        'amount' => (float) $row['amount'],
                    ];

                    if ($receipt !== null) {
                        $removedIds = array_values(array_diff($oldDeviceIds, array_map(fn (Device $device): int => $device->id, $devices)));
                        $deviceStatuses->cancelSource($receipt, $removedIds, 'receipt_edit:'.Str::uuid());
                        $receipt->update($attributes);
                        $savedReceipt = $receipt;
                    } else {
                        $savedReceipt = Receipt::create($attributes);
                    }

                    $package = $packageBarcode !== null && $devices !== []
                        ? $this->resolvePackage($packageBarcode, (int) $row['item_id'])
                        : null;
                    $operationKey = 'receipt:'.$savedReceipt->id.':'.Str::uuid();

                    foreach ($devices as $device) {
                        if (in_array($device->id, $oldDeviceIds, true)) {
                            if ($package !== null && $device->device_package_id !== $package->id) {
                                throw ValidationException::withMessages(['packageBarcode' => 'Связь устройства с коробкой нельзя менять обычным редактированием прихода.']);
                            }

                            continue;
                        }

                        $deviceStatuses->receive($device, $savedReceipt, $operationKey, $package?->id, $package !== null);
                        $savedReceipt->devices()->syncWithoutDetaching([$device->id]);
                    }
                }
            });

            return ['success' => true, 'message' => $receiptId ? 'Приход обновлен!' : 'Партийный приход сохранен!'];
        } catch (\Exception $exception) {
            return ['success' => false, 'message' => 'Ошибка: '.$exception->getMessage()];
        }
    }

    /**
     * @return list<string>
     */
    private function parseBarcodes(string $barcodes): array
    {
        $parsed = array_values(array_filter(array_map('trim', explode(',', $barcodes)), fn (string $barcode): bool => $barcode !== ''));

        if (count($parsed) !== count(array_unique($parsed))) {
            throw ValidationException::withMessages(['rows' => 'Заводской номер указан несколько раз.']);
        }

        sort($parsed, SORT_STRING);

        return $parsed;
    }

    private function resolvePackage(string $barcode, int $modelId): DevicePackage
    {
        $package = DevicePackage::query()->firstOrCreate(['barcode' => $barcode], ['model_id' => $modelId]);
        $package = DevicePackage::query()->lockForUpdate()->findOrFail($package->id);

        if ((int) $package->model_id !== $modelId) {
            throw ValidationException::withMessages(['packageBarcode' => "Коробка {$barcode} принадлежит другому товару."]);
        }

        return $package;
    }

    private function loadReceipt(int $receiptId): ?array
    {
        $receipt = Receipt::with(['devices', 'item.currency', 'warehouse'])->find($receiptId);

        if (! $receipt) {
            return null;
        }

        return [
            'id' => $receipt->id,
            'date' => $receipt->date->format('Y-m-d'),
            'warehouse_id' => $receipt->warehouse_id,
            'item' => [
                'item_id' => $receipt->item_id,
                'item_name' => $receipt->item?->name ?? '',
                'amount' => $receipt->amount,
                'cost' => $receipt->cost,
                'currency' => $receipt->item?->currency?->name ?? '',
                'barcodes' => $receipt->devices->whereIn('id', $receipt->activeDeviceIds())->pluck('barcode')->implode(', '),
            ],
        ];
    }
}
