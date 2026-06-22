<?php

namespace Modules\Inventory\Livewire;

use Ijpatricio\Mingle\Concerns\InteractsWithMingles;
use Ijpatricio\Mingle\Contracts\HasMingles;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Modules\Inventory\Models\Receipt;
use Modules\Inventory\Models\Warehouse;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\DevicePackage;
use Modules\Trade\Models\Good;

class BatchReceiptApp extends Component implements HasMingles
{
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
            'goods' => Good::query()->with('currency')->orderBy('sort_order')->get()->map(fn (Good $g) => [
                'id' => $g->id,
                'name' => $g->name,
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

    /**
     * Berilgan barcode'lar uchun "barcode => коробка barcode" xaritasini qaytaradi
     * (qutiga tegishli bo'lmasa null). Modal donalarni коробка bo'yicha guruhlaydi.
     *
     * @param  list<string>  $barcodes
     * @return array<string, ?string>
     */
    public function barcodePackages(array $barcodes): array
    {
        $barcodes = array_values(array_filter(array_map(
            static fn ($barcode): string => trim((string) $barcode),
            $barcodes,
        )));

        if ($barcodes === []) {
            return [];
        }

        return Device::query()
            ->with('package:id,barcode')
            ->whereIn('barcode', $barcodes)
            ->get()
            ->mapWithKeys(static fn (Device $device): array => [$device->barcode => $device->package?->barcode])
            ->all();
    }

    public function scanBarcode(string $barcode): array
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

        $modelId = Device::detectModelId($barcode);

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
        if (empty($rows)) {
            return ['success' => false, 'message' => 'Добавьте хотя бы одно устройство'];
        }

        try {
            DB::transaction(function () use ($date, $warehouseId, $rows, $receiptId, $packageBarcode) {
                // Edit rejimda — mavjud receipt ni yangilash
                if ($receiptId) {
                    $receipt = Receipt::findOrFail($receiptId);
                    $receipt->devices()->detach();

                    $row = $rows[0];
                    $itemId = $row['item_id'];

                    $deviceIds = $this->processBarcodesForItem($row['barcodes'] ?? '', $itemId);

                    $totalAmount = (float) ($row['amount'] ?? 1);
                    if (count($deviceIds) > 0) {
                        $totalAmount = max($totalAmount, count($deviceIds));
                    }

                    $receipt->update([
                        'date' => $date,
                        'item_id' => $itemId,
                        'warehouse_id' => $warehouseId,
                        'cost' => (float) ($row['cost'] ?? 0),
                        'amount' => $totalAmount,
                    ]);

                    if (! empty($deviceIds)) {
                        $receipt->devices()->attach($deviceIds);

                        Device::whereIn('id', $deviceIds)
                            ->update(['status' => DeviceStatusEnum::InStock]);
                    }

                    // Korobka barkodi bilan DevicePackage yaratish
                    if ($packageBarcode && ! empty($deviceIds)) {
                        $this->linkDevicesToPackage($packageBarcode, $itemId, $deviceIds);
                    }

                    return;
                }

                // Create rejim — yangi receipt lar yaratish
                $allDeviceIdsByItem = [];

                foreach ($rows as $row) {
                    $itemId = $row['item_id'];
                    $deviceIds = $this->processBarcodesForItem($row['barcodes'] ?? '', $itemId);

                    $totalAmount = (float) ($row['amount'] ?? 1);
                    if (count($deviceIds) > 0) {
                        $totalAmount = max($totalAmount, count($deviceIds));
                    }

                    $receipt = Receipt::create([
                        'date' => $date,
                        'item_id' => $itemId,
                        'warehouse_id' => $warehouseId,
                        'cost' => (float) ($row['cost'] ?? 0),
                        'amount' => $totalAmount,
                    ]);

                    if (! empty($deviceIds)) {
                        $receipt->devices()->attach($deviceIds);

                        Device::whereIn('id', $deviceIds)
                            ->update(['status' => DeviceStatusEnum::InStock]);

                        $allDeviceIdsByItem[$itemId] = array_merge($allDeviceIdsByItem[$itemId] ?? [], $deviceIds);
                    }
                }

                // Korobka barkodi bilan DevicePackage yaratish
                if ($packageBarcode && ! empty($allDeviceIdsByItem)) {
                    foreach ($allDeviceIdsByItem as $itemId => $deviceIds) {
                        $this->linkDevicesToPackage($packageBarcode, $itemId, $deviceIds);
                    }
                }
            });

            return ['success' => true, 'message' => $receiptId ? 'Приход обновлен!' : 'Партийный приход сохранен!'];
        } catch (\Exception $e) {
            return ['success' => false, 'message' => 'Ошибка: '.$e->getMessage()];
        }
    }

    private function processBarcodesForItem(string $barcodes, int $itemId): array
    {
        $deviceIds = [];

        if (empty($barcodes)) {
            return $deviceIds;
        }

        $barcodeList = array_filter(array_map('trim', explode(',', $barcodes)));
        foreach ($barcodeList as $barcode) {
            $device = Device::updateOrCreate(
                ['barcode' => $barcode],
                [
                    'factory_number' => $barcode,
                    'model_id' => $itemId,
                    'status' => DeviceStatusEnum::InStock,
                ]
            );
            $deviceIds[] = $device->id;
        }

        return $deviceIds;
    }

    private function linkDevicesToPackage(string $packageBarcode, int $modelId, array $deviceIds): void
    {
        $package = DevicePackage::updateOrCreate(
            ['barcode' => $packageBarcode],
            ['model_id' => $modelId]
        );

        Device::whereIn('id', $deviceIds)
            ->update(['device_package_id' => $package->id]);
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
                'barcodes' => $receipt->devices->pluck('barcode')->implode(', '),
            ],
        ];
    }
}
