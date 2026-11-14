<?php

namespace Modules\Inventory\Livewire;

use Ijpatricio\Mingle\Concerns\InteractsWithMingles;
use Ijpatricio\Mingle\Contracts\HasMingles;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Modules\Inventory\Actions\CalculateWarehouseBalanceFromDate;
use Modules\Inventory\Actions\ReadWarehouseTransferImport;
use Modules\Inventory\Models\Warehouse;
use Modules\Inventory\Models\WarehouseTransfer;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\DevicePackage;
use Modules\Trade\Models\Good;
use Modules\Trade\Models\GoodCategory;
use Modules\Trade\Services\DeviceModelResolver;

class WarehouseTransferApp extends Component implements HasMingles
{
    use InteractsWithMingles;
    use WithFileUploads;

    public const IMPORT_MAX_SIZE_KB = 5120;

    /**
     * Excel file uploaded from the Vue dialog right before importItems() is called.
     */
    public ?TemporaryUploadedFile $importFile = null;

    public function component(): string
    {
        return 'Modules/Inventory/resources/js/WarehouseTransferApp/index.js';
    }

    public function mingleData(): array
    {
        return [
            'categories' => GoodCategory::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'name'])->toArray(),
            'goods' => Good::query()->with('category')->orderBy('sort_order')->orderBy('name')->get()->map(fn (Good $good): array => [
                'id' => $good->id,
                'name' => $good->name,
                'category_id' => $good->category_id,
                'category_name' => $good->category?->name,
                'units_per_package' => $good->units_per_package,
            ])->all(),
            'warehouses' => Warehouse::query()->orderBy('id')->get(['id', 'name'])->toArray(),
            'defaultDate' => now()->format('Y-m-d'),
        ];
    }

    /**
     * Resolves a scanned device or package barcode to the product and quantity it adds to the transfer.
     *
     * @return array{found: bool, item_id?: int, amount?: int}
     */
    public function scanBarcode(DeviceModelResolver $deviceModelResolver, string $barcode): array
    {
        $barcode = trim($barcode);

        if (str_starts_with($barcode, 'C')) {
            $package = DevicePackage::query()->withCount('devices')->where('barcode', $barcode)->first();

            return $package ? $this->scannedGood($package->model_id, max(1, $package->devices_count)) : ['found' => false];
        }

        $modelId = Device::query()->where('barcode', $barcode)->value('model_id') ?? $deviceModelResolver->detectModelId($barcode);

        return $modelId ? $this->scannedGood($modelId, 1) : ['found' => false];
    }

    /**
     * @return array{rows?: list<array{item_id: int, amount: int}>, skipped?: list<string>, errors?: array<string, list<string>>}
     */
    public function importItems(): array
    {
        try {
            $validator = Validator::make(['importFile' => $this->importFile], [
                'importFile' => ['required', 'file', 'max:'.self::IMPORT_MAX_SIZE_KB, 'mimes:xlsx,xls,csv,txt'],
            ], [
                'importFile.required' => 'Выберите файл Excel.',
                'importFile.max' => 'Файл не должен быть больше 5 МБ.',
                'importFile.mimes' => 'Поддерживаются только файлы Excel (xlsx, xls) и CSV.',
            ]);

            if ($validator->fails()) {
                return ['errors' => $validator->errors()->toArray()];
            }

            return ReadWarehouseTransferImport::run($this->importFile->getRealPath());
        } finally {
            $this->reset('importFile');
        }
    }

    /**
     * Creates one warehouse transfer per row; the balances are recalculated once for the whole document.
     *
     * @param  list<array{item_id: mixed, amount: mixed}>  $rows
     * @return array{success: bool, message: string, errors?: array<string, list<string>>}
     */
    public function save(?string $date, ?int $fromWarehouseId, ?int $toWarehouseId, ?string $note, array $rows): array
    {
        $this->authorize('create', WarehouseTransfer::class);

        $validator = Validator::make(compact('date', 'fromWarehouseId', 'toWarehouseId', 'note', 'rows'), [
            'date' => ['required', 'date_format:Y-m-d'],
            'fromWarehouseId' => ['required', 'integer', 'exists:warehouses,id'],
            'toWarehouseId' => ['required', 'integer', 'exists:warehouses,id', 'different:fromWarehouseId'],
            'note' => ['nullable', 'string', 'max:1000'],
            'rows' => ['required', 'array', 'min:1'],
            'rows.*.item_id' => ['required', 'integer', 'exists:goods,id'],
            'rows.*.amount' => ['required', 'integer', 'min:1'],
        ], [
            'date.required' => 'Укажите дату перемещения.',
            'date.date_format' => 'Укажите корректную дату перемещения.',
            'fromWarehouseId.required' => 'Выберите склад, откуда перемещаются товары.',
            'toWarehouseId.required' => 'Выберите склад, куда перемещаются товары.',
            'toWarehouseId.different' => 'Склад отправителя и склад получателя должны отличаться.',
            'fromWarehouseId.exists' => 'Склад отправителя не найден.',
            'toWarehouseId.exists' => 'Склад получателя не найден.',
            'note.max' => 'Примечание не должно быть длиннее 1000 символов.',
            'rows.required' => 'Добавьте хотя бы один товар.',
            'rows.min' => 'Добавьте хотя бы один товар.',
            'rows.*.item_id.required' => 'Выберите товар во всех строках.',
            'rows.*.item_id.exists' => 'Выбранный товар не найден.',
            'rows.*.amount.required' => 'Укажите количество во всех строках.',
            'rows.*.amount.integer' => 'Количество должно быть целым числом.',
            'rows.*.amount.min' => 'Количество должно быть больше нуля.',
        ]);

        if ($validator->fails()) {
            return [
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors()->toArray(),
            ];
        }

        DB::transaction(function () use ($date, $fromWarehouseId, $toWarehouseId, $note, $rows): void {
            WarehouseTransfer::withoutEvents(function () use ($date, $fromWarehouseId, $toWarehouseId, $note, $rows): void {
                foreach ($rows as $row) {
                    WarehouseTransfer::query()->create([
                        'date' => $date,
                        'from_warehouse_id' => $fromWarehouseId,
                        'to_warehouse_id' => $toWarehouseId,
                        'item_id' => (int) $row['item_id'],
                        'amount' => (int) $row['amount'],
                        'note' => filled($note) ? trim($note) : null,
                    ]);
                }
            });

            CalculateWarehouseBalanceFromDate::run($date);
        });

        return ['success' => true, 'message' => 'Перемещение создано: '.count($rows).' поз.'];
    }

    /**
     * @return array{found: bool, item_id?: int, amount?: int}
     */
    private function scannedGood(int $goodId, int $amount): array
    {
        if (! Good::query()->whereKey($goodId)->exists()) {
            return ['found' => false];
        }

        return ['found' => true, 'item_id' => $goodId, 'amount' => $amount];
    }
}
