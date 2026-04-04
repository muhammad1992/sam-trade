<?php

namespace Modules\Inventory\Livewire;

use Ijpatricio\Mingle\Concerns\InteractsWithMingles;
use Ijpatricio\Mingle\Contracts\HasMingles;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Modules\Inventory\Models\Receipt;
use Modules\Inventory\Models\Warehouse;
use Modules\Repair\Enums\DeviceStatusEnum;
use Modules\Repair\Models\Device;
use Modules\Trade\Models\Good;

class BatchReceiptApp extends Component implements HasMingles
{
    use InteractsWithMingles;

    public function component(): string
    {
        return 'Modules/Inventory/resources/js/BatchReceiptApp/index.js';
    }

    public function mingleData(): array
    {
        return [
            'goods' => Good::query()->with('currency')->orderBy('sort_order')->get()->map(fn (Good $g) => [
                'id' => $g->id,
                'name' => $g->name,
                'cost' => $g->cost,
                'currency' => $g->currency?->name ?? '',
            ])->toArray(),
            'warehouses' => Warehouse::query()->get(['id', 'name'])->toArray(),
            'defaultWarehouseId' => Warehouse::MainId,
            'defaultDate' => now()->format('Y-m-d'),
        ];
    }

    public function scanBarcode(string $barcode): array
    {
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

        return [
            'found' => false,
            'barcode' => $barcode,
        ];
    }

    public function save(string $date, int $warehouseId, array $rows): array
    {
        if (empty($rows)) {
            return ['success' => false, 'message' => 'Добавьте хотя бы одно устройство'];
        }

        try {
            DB::transaction(function () use ($date, $warehouseId, $rows) {
                // Tovar bo'yicha guruhlash
                $grouped = [];
                foreach ($rows as $row) {
                    $itemId = $row['item_id'];
                    if (! isset($grouped[$itemId])) {
                        $grouped[$itemId] = [
                            'cost' => $row['cost'],
                            'devices' => [],
                        ];
                    }
                    $grouped[$itemId]['devices'][] = $row;
                }

                foreach ($grouped as $itemId => $group) {
                    $deviceIds = [];

                    foreach ($group['devices'] as $deviceData) {
                        if (! empty($deviceData['device_id'])) {
                            $deviceIds[] = $deviceData['device_id'];
                        } else {
                            $device = Device::updateOrCreate(
                                ['barcode' => $deviceData['barcode']],
                                [
                                    'factory_number' => $deviceData['barcode'],
                                    'model_id' => $itemId,
                                    'status' => DeviceStatusEnum::InStock,
                                    'device_package_id' => null,
                                ]
                            );
                            $deviceIds[] = $device->id;
                        }
                    }

                    $totalAmount = array_sum(array_column($group['devices'], 'amount')) ?: count($deviceIds);

                    $receipt = Receipt::create([
                        'date' => $date,
                        'item_id' => $itemId,
                        'warehouse_id' => $warehouseId,
                        'cost' => $group['cost'],
                        'amount' => $totalAmount,
                    ]);

                    $receipt->devices()->attach($deviceIds);

                    Device::whereIn('id', $deviceIds)
                        ->update(['status' => DeviceStatusEnum::InStock]);
                }
            });

            return ['success' => true, 'message' => 'Партийный приход сохранен!'];
        } catch (\Exception $e) {
            return ['success' => false, 'message' => 'Ошибка: '.$e->getMessage()];
        }
    }
}
