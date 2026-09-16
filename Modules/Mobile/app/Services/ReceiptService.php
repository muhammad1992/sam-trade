<?php

namespace Modules\Mobile\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Inventory\Models\Receipt;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\DevicePackage;
use Modules\Trade\Services\DeviceStatusService;

class ReceiptService
{
    public function __construct(private readonly DeviceStatusService $deviceStatuses) {}

    /**
     * @param  array{date?: ?string, warehouse_id: int, rows: list<array{item_id: int, amount: int|float, package_barcode?: ?string, barcodes?: list<string>}>}  $data
     * @return array{receipt_ids: list<int>, device_count: int, package_count: int}
     */
    public function save(array $data): array
    {
        return DB::transaction(function () use ($data): array {
            $groups = $this->groupRows($data['rows']);
            $barcodes = array_merge(...array_map(fn (array $group): array => array_keys($group['barcodes']), $groups));
            Device::query()->whereIn('barcode', $barcodes)->orderBy('id')->lockForUpdate()->get();
            $receiptIds = [];
            $deviceCount = 0;
            $packages = [];

            foreach ($groups as $itemId => $group) {
                $receipt = Receipt::create([
                    'date' => $data['date'] ?? now()->format('Y-m-d'),
                    'item_id' => $itemId,
                    'warehouse_id' => $data['warehouse_id'],
                    'cost' => null,
                    'amount' => $group['amount'],
                ]);
                $operationKey = 'receipt:'.$receipt->id.':'.Str::uuid();
                $resolvedPackages = [];
                $packagesByBarcode = [];

                foreach ($group['barcodes'] as $barcode => $packageBarcode) {
                    $package = $packageBarcode !== null
                        ? ($resolvedPackages[$packageBarcode] ??= $this->resolvePackage($packageBarcode, $itemId))
                        : null;

                    $packagesByBarcode[$barcode] = $package?->id;

                    if ($package !== null) {
                        $packages[$package->id] = true;
                    }
                }

                $deviceIds = $this->deviceStatuses->receiveBatch($packagesByBarcode, $itemId, $receipt, $operationKey);
                $deviceCount += count($deviceIds);
                // receiveBatch returns replayed devices too; skip the ones already linked to this receipt.
                $linkedIds = $receipt->devices()->allRelatedIds()->all();

                foreach (array_chunk(array_values(array_diff($deviceIds, $linkedIds)), 500) as $chunk) {
                    $receipt->devices()->attach($chunk);
                }

                $receiptIds[] = $receipt->id;
            }

            return [
                'receipt_ids' => $receiptIds,
                'device_count' => $deviceCount,
                'package_count' => count($packages),
            ];
        });
    }

    /**
     * @param  list<array{item_id: int, amount: int|float, package_barcode?: ?string, barcodes?: list<string>}>  $rows
     * @return array<int, array{amount: float, barcodes: array<string, ?string>}>
     */
    private function groupRows(array $rows): array
    {
        $groups = [];
        $seen = [];

        foreach ($rows as $index => $row) {
            $itemId = (int) $row['item_id'];
            $amount = $row['amount'] ?? null;
            $barcodes = array_values(array_unique(array_filter(array_map('trim', $row['barcodes'] ?? []), fn (string $barcode): bool => $barcode !== '')));

            if (! is_numeric($amount) || (float) $amount < count($barcodes)) {
                throw ValidationException::withMessages([
                    "rows.{$index}.amount" => 'Количество заводских номеров не может превышать количество товара. Укажите количество отдельно.',
                ]);
            }

            $packageBarcode = trim($row['package_barcode'] ?? '') ?: null;
            $groups[$itemId] ??= ['amount' => 0.0, 'barcodes' => []];
            $groups[$itemId]['amount'] += (float) $amount;

            foreach ($barcodes as $barcode) {
                if (isset($seen[$barcode])) {
                    throw ValidationException::withMessages(['rows' => "Заводской номер {$barcode} указан несколько раз."]);
                }

                $seen[$barcode] = true;
                $groups[$itemId]['barcodes'][$barcode] = $packageBarcode;
            }
        }

        ksort($groups);

        foreach ($groups as &$group) {
            ksort($group['barcodes'], SORT_STRING);
        }

        return $groups;
    }

    private function resolvePackage(string $barcode, int $modelId): DevicePackage
    {
        $package = DevicePackage::query()->firstOrCreate(['barcode' => $barcode], ['model_id' => $modelId]);
        $package = DevicePackage::query()->lockForUpdate()->findOrFail($package->id);

        if ((int) $package->model_id !== $modelId) {
            throw ValidationException::withMessages(['rows' => "Коробка {$barcode} принадлежит другому товару."]);
        }

        return $package;
    }
}
