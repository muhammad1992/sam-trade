<?php

namespace Modules\Trade\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Inventory\Actions\CalculateWarehouseBalanceFromDate;
use Modules\Inventory\Models\Warehouse;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Enums\ModuleTypeEnum;
use Modules\Trade\Exceptions\ModuleReplacementConflictException;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\DevicePackage;
use Modules\Trade\Models\Good;
use Modules\Trade\Models\ModuleReplacement;
use Modules\Trade\Models\ModuleReplacementDevice;

class ModuleReplacementService
{
    public function __construct(
        private readonly DeviceModelResolver $deviceModelResolver,
        private readonly DeviceStatusService $statuses,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function preview(string $barcode, ModuleTypeEnum $module): array
    {
        $barcode = trim($barcode);

        if (str_starts_with($barcode, 'C')) {
            $package = DevicePackage::query()
                ->with(['good', 'devices' => fn ($query) => $query->orderBy('id')])
                ->where('barcode', $barcode)
                ->first();

            return $package === null
                ? ['found' => false, 'isPackage' => true, 'barcode' => $barcode]
                : $this->previewPackage($package, $module);
        }

        $device = Device::query()
            ->with(['model', 'package.good', 'package.devices' => fn ($query) => $query->orderBy('id')])
            ->where('barcode', $barcode)
            ->first();

        if ($device === null) {
            return ['found' => false, 'isPackage' => false, 'barcode' => $barcode];
        }

        if ($device->package !== null) {
            return $this->previewPackage($device->package, $module, $device->barcode);
        }

        $toModelId = $this->deviceModelResolver->resolveModifiedModelId($device->barcode, $module);
        $toModel = $toModelId !== null ? Good::query()->find($toModelId) : null;

        return [
            'found' => true,
            'isPackage' => false,
            'device_id' => $device->id,
            'barcode' => $device->barcode,
            'status' => $device->status->value,
            'from_item_id' => $device->model_id,
            'from_item_name' => $device->model?->name ?? '',
            'to_item_id' => $toModelId,
            'to_item_name' => $toModel?->name ?? '',
            'new_module' => $module->label(),
            'can_replace' => ($reason = $this->deviceReplacementReason($device, $module, $toModelId)) === null,
            'reason' => $reason,
        ];
    }

    /**
     * @param  array{date?: string, warehouse_id?: int, new_module: ModuleTypeEnum, note?: ?string, created_by?: ?int, rows: list<array{package_barcode?: ?string, barcodes?: list<string>}>}  $data
     *
     * @throws ModuleReplacementConflictException
     * @throws \Throwable
     */
    public function create(array $data): ModuleReplacement
    {
        return DB::transaction(function () use ($data): ModuleReplacement {
            $date = $data['date'] ?? now()->format('Y-m-d');
            $module = $data['new_module'];
            $barcodes = collect($data['rows'])
                ->flatMap(fn (array $row): array => $row['barcodes'] ?? [])
                ->map(fn ($barcode): string => trim((string) $barcode))
                ->filter()
                ->unique()
                ->values();

            $devices = Device::query()
                ->whereIn('barcode', $barcodes)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('barcode');
            $latestReceiptDates = DB::table('receipt_devices as rd')
                ->join('receipts as r', 'r.id', '=', 'rd.receipt_id')
                ->whereIn('rd.device_id', $devices->pluck('id'))
                ->whereNull('r.deleted_at')
                ->groupBy('rd.device_id')
                ->selectRaw('rd.device_id, MAX(r.date) AS latest_date')
                ->pluck('latest_date', 'device_id');
            $conflicts = [];

            foreach ($barcodes as $barcode) {
                /** @var Device|null $device */
                $device = $devices->get($barcode);

                if ($device === null) {
                    $conflicts[] = [
                        'barcode' => $barcode,
                        'reason' => 'not_found',
                    ];

                    continue;
                }

                $reason = $this->deviceReplacementReason(
                    $device,
                    $module,
                    $this->deviceModelResolver->resolveModifiedModelId($device->barcode, $module),
                );

                if ($reason !== null) {
                    $conflicts[] = [
                        'barcode' => $barcode,
                        'reason' => $reason,
                    ];
                } elseif (($latestReceiptDates[$device->id] ?? null) > $date) {
                    $conflicts[] = [
                        'barcode' => $barcode,
                        'reason' => 'before_receipt',
                    ];
                }
            }

            $packageIds = $devices->pluck('device_package_id')->filter()->unique()->values();
            $packages = DevicePackage::query()
                ->whereKey($packageIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');
            $packageDevices = Device::query()
                ->whereIn('device_package_id', $packageIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->groupBy('device_package_id');
            $submittedBarcodes = $barcodes->all();

            foreach ($packages as $package) {
                $devicesInPackage = $packageDevices->get($package->id) ?? collect();

                if ($devicesInPackage->contains('status', DeviceStatusEnum::Reserved)) {
                    $conflicts[] = [
                        'barcode' => $package->barcode,
                        'reason' => 'package_reserved',
                    ];

                    continue;
                }

                $inStockBarcodes = $devicesInPackage
                    ->where('status', DeviceStatusEnum::InStock)
                    ->pluck('barcode');

                if ($inStockBarcodes->diff($submittedBarcodes)->isNotEmpty()) {
                    $conflicts[] = [
                        'barcode' => $package->barcode,
                        'reason' => 'partial_package',
                    ];
                }
            }

            if ($conflicts !== []) {
                throw new ModuleReplacementConflictException(
                    'Некоторые устройства нельзя заменить',
                    'REPLACEMENT_CONFLICT',
                    $conflicts,
                );
            }

            $replacement = ModuleReplacement::create([
                'date' => $date,
                'warehouse_id' => $data['warehouse_id'] ?? Warehouse::MainId,
                'new_module' => $module,
                'note' => $data['note'] ?? null,
                'created_by' => $data['created_by'] ?? auth()->id(),
            ]);

            foreach ($barcodes as $barcode) {
                $device = $devices->get($barcode);
                $toModelId = $this->deviceModelResolver->resolveModifiedModelId($device->barcode, $module);

                $replacement->devices()->create([
                    'device_id' => $device->id,
                    'from_model_id' => $device->model_id,
                    'to_model_id' => $toModelId,
                    'device_package_id' => $device->device_package_id,
                ]);

                if ($device->device_package_id !== null) {
                    DevicePackage::query()
                        ->whereKey($device->device_package_id)
                        ->update(['model_id' => $toModelId]);
                }

                $this->statuses->recordPlacement($device, $replacement, 'create:'.$device->id, $device->device_package_id, $toModelId);
            }

            CalculateWarehouseBalanceFromDate::run($date);

            return $replacement->load('devices');
        });
    }

    /**
     * @throws ModuleReplacementConflictException
     * @throws \Throwable
     */
    public function revert(ModuleReplacement $replacement): void
    {
        $this->transitionReplacement(
            $replacement,
            expectedModelColumn: 'to_model_id',
            targetModelColumn: 'from_model_id',
            conflictMessage: 'Замена модуля не может быть удалена: устройства изменились',
        );
    }

    /**
     * @throws ModuleReplacementConflictException
     * @throws \Throwable
     */
    public function apply(ModuleReplacement $replacement): void
    {
        $this->transitionReplacement(
            $replacement,
            expectedModelColumn: 'from_model_id',
            targetModelColumn: 'to_model_id',
            conflictMessage: 'Замена модуля не может быть восстановлена: устройства изменились',
        );
    }

    /**
     * @param  'from_model_id'|'to_model_id'  $expectedModelColumn
     * @param  'from_model_id'|'to_model_id'  $targetModelColumn
     *
     * @throws ModuleReplacementConflictException
     * @throws \Throwable
     */
    private function transitionReplacement(
        ModuleReplacement $replacement,
        string $expectedModelColumn,
        string $targetModelColumn,
        string $conflictMessage,
    ): void {
        DB::transaction(function () use ($replacement, $expectedModelColumn, $targetModelColumn, $conflictMessage): void {
            $rows = $replacement->devices()->get();
            $devices = Device::query()
                ->whereIn('id', $rows->pluck('device_id'))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');
            $conflicts = [];

            foreach ($rows as $row) {
                $device = $devices->get($row->device_id);

                if ($device === null
                    || $device->status !== DeviceStatusEnum::InStock
                    || $device->model_id !== $row->getAttribute($expectedModelColumn)) {
                    $conflicts[] = [
                        'barcode' => $device?->barcode ?? (string) $row->device_id,
                        'reason' => 'changed_since',
                    ];
                }
            }

            if ($conflicts !== []) {
                throw new ModuleReplacementConflictException(
                    $conflictMessage,
                    'REPLACEMENT_CONFLICT',
                    $conflicts,
                );
            }

            foreach ($rows->whereNotNull('device_package_id')->groupBy('device_package_id') as $packageId => $packageRows) {
                $inStockDeviceIds = Device::query()
                    ->where('device_package_id', $packageId)
                    ->whereIn('status', [DeviceStatusEnum::InStock, DeviceStatusEnum::Reserved])
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->pluck('id');

                if ($inStockDeviceIds->diff($packageRows->pluck('device_id'))->isNotEmpty()) {
                    throw new ModuleReplacementConflictException($conflictMessage, 'REPLACEMENT_CONFLICT', [
                        ['barcode' => (string) $packageId, 'reason' => 'changed_since'],
                    ]);
                } else {
                    /** @var ModuleReplacementDevice $firstRow */
                    $firstRow = $packageRows->first();

                    DevicePackage::query()
                        ->whereKey($packageId)
                        ->update(['model_id' => $firstRow->getAttribute($targetModelColumn)]);
                }
            }

            if ($targetModelColumn === 'from_model_id') {
                try {
                    $this->statuses->cancelSource($replacement, $rows->pluck('device_id')->all());
                } catch (ValidationException $exception) {
                    throw new ModuleReplacementConflictException($exception->getMessage(), 'REPLACEMENT_CONFLICT', [
                        ['barcode' => (string) $replacement->id, 'reason' => 'changed_since'],
                    ]);
                }
            } else {
                $revision = (string) Str::uuid();
                foreach ($rows as $row) {
                    $device = $devices->get($row->device_id);
                    $this->statuses->recordPlacement($device, $replacement, 'restore:'.$revision, $device->device_package_id, $row->getAttribute($targetModelColumn));
                }
            }
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function previewPackage(
        DevicePackage $package,
        ModuleTypeEnum $module,
        ?string $expandedFrom = null,
    ): array {
        $devices = $package->devices;
        $inStock = $devices->where('status', DeviceStatusEnum::InStock);
        $sold = $devices->where('status', DeviceStatusEnum::Sold);
        $reserved = $devices->where('status', DeviceStatusEnum::Reserved);
        $sampleBarcode = $inStock->first()?->barcode ?? $devices->first()?->barcode;
        $toModelId = $sampleBarcode !== null
            ? $this->deviceModelResolver->resolveModifiedModelId($sampleBarcode, $module)
            : null;
        $toModel = $toModelId !== null ? Good::query()->find($toModelId) : null;
        $reason = match (true) {
            $reserved->isNotEmpty() => 'package_reserved',
            $inStock->isEmpty() => 'not_in_stock',
            $this->deviceModelResolver->moduleOfModel($package->model_id) === null => 'unknown_model',
            $this->deviceModelResolver->moduleOfModel($package->model_id) === $module => 'same_module',
            $toModelId === null => 'no_target',
            default => null,
        };

        return [
            'found' => true,
            'isPackage' => true,
            'barcode' => $package->barcode,
            'expanded_from' => $expandedFrom,
            'from_item_id' => $package->model_id,
            'from_item_name' => $package->good?->name ?? '',
            'to_item_id' => $toModelId,
            'to_item_name' => $toModel?->name ?? '',
            'new_module' => $module->label(),
            'units_per_package' => $toModel?->units_per_package,
            'devices' => $devices->map(fn (Device $device): array => [
                'barcode' => $device->barcode,
                'status' => $device->status->value,
            ])->values()->all(),
            'in_stock' => $inStock->count(),
            'sold' => $sold->count(),
            'reserved' => $reserved->count(),
            'can_replace' => $reason === null,
            'reason' => $reason,
        ];
    }

    private function deviceReplacementReason(
        Device $device,
        ModuleTypeEnum $module,
        ?int $toModelId,
    ): ?string {
        if ($device->status !== DeviceStatusEnum::InStock) {
            return match ($device->status) {
                DeviceStatusEnum::Reserved => 'reserved',
                DeviceStatusEnum::Sold => 'sold',
                default => 'not_in_stock',
            };
        }

        if ($this->deviceModelResolver->moduleOfModel($device->model_id) === null) {
            return 'unknown_model';
        }

        if ($this->deviceModelResolver->moduleOfModel($device->model_id) === $module) {
            return 'same_module';
        }

        return $toModelId === null ? 'no_target' : null;
    }
}
