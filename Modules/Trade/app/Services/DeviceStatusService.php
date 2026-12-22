<?php

namespace Modules\Trade\Services;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Inventory\Models\OutFlow;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Enums\OrderStatusesEnum;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\DevicePackage;
use Modules\Trade\Models\DeviceReturn;
use Modules\Trade\Models\DeviceStatusOperation;
use Modules\Trade\Models\Good;
use Modules\Trade\Models\Order;

class DeviceStatusService
{
    public function __construct(private DeviceModelResolver $modelResolver) {}

    public function register(string $barcode, int $modelId): Device
    {
        $barcode = trim($barcode);

        return (new Device)->getConnection()->transaction(function () use ($barcode, $modelId): Device {
            $device = Device::query()->where('barcode', $barcode)->lockForUpdate()->first();

            if (! $device) {
                if ($barcode === '' || $this->modelResolver->detectModelId($barcode) !== $modelId || ! Good::query()->whereKey($modelId)->exists()) {
                    $this->fail("Не удалось определить товар по штрихкоду {$barcode}.");
                }

                $device = Device::query()->firstOrCreate(['barcode' => $barcode], [
                    'factory_number' => $barcode,
                    'model_id' => $modelId,
                    'status' => DeviceStatusEnum::Pending,
                ]);
                $device = Device::query()->lockForUpdate()->findOrFail($device->id);
            }

            if ($device->factory_number !== $barcode || (int) $device->model_id !== $modelId) {
                $this->fail("Штрихкод {$barcode} не соответствует заводскому номеру или текущему товару устройства.");
            }

            $this->baselineLocked($device);

            return $device;
        });
    }

    public function baseline(Device $device): DeviceStatusOperation
    {
        return $device->getConnection()->transaction(function () use ($device): DeviceStatusOperation {
            return $this->baselineLocked(Device::query()->lockForUpdate()->findOrFail($device->id));
        });
    }

    public function confirm(Device $device, Model $source, string $operationKey, ?int $packageId = null, bool $attachPackage = false): DeviceStatusOperation
    {
        return $this->apply($device, $source, $operationKey, 'confirmation', function (Device $locked, array $state) use ($source, $packageId, $attachPackage): array {
            if ($locked->status !== DeviceStatusEnum::Reserved) {
                $state['status'] = DeviceStatusEnum::InStock->value;
                $state['active_order_id'] = null;
            }

            $state['availability_source_type'] = $source->getMorphClass();
            $state['availability_source_id'] = $source->getKey();

            return $this->withPackage($locked, $state, $packageId, $attachPackage);
        });
    }

    public function receive(Device $device, Model $source, string $operationKey, ?int $packageId = null, bool $attachPackage = false): DeviceStatusOperation
    {
        return $this->apply($device, $source, $operationKey, 'receipt', function (Device $locked, array $state) use ($source, $packageId, $attachPackage): array {
            return $this->withPackage($locked, $this->receivedState($state, $source), $packageId, $attachPackage);
        });
    }

    /**
     * Registers and receives a group atomically, retaining each device's history.
     * Null package IDs preserve the current placement, as a loose receipt does.
     *
     * @param  array<string|int, int|null>  $packagesByBarcode  Normalized factory barcodes and package IDs.
     * @return list<int>
     */
    public function receiveBatch(array $packagesByBarcode, int $modelId, Model $source, string $operationKey): array
    {
        if (! $source->exists || $operationKey === '') {
            $this->fail('Для изменения статуса требуется сохранённый документ и ключ операции.');
        }

        if ($packagesByBarcode === []) {
            return [];
        }

        return (new Device)->getConnection()->transaction(function () use ($packagesByBarcode, $modelId, $source, $operationKey): array {
            $devices = $this->registerBatchLocked(array_map('strval', array_keys($packagesByBarcode)), $modelId);
            $this->baselineBatchLocked($devices);
            /** @var EloquentCollection<int, DevicePackage> $packages */
            $packages = DevicePackage::query()->whereKey(array_values(array_unique(array_filter($packagesByBarcode))))
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $existing = $this->sourceOperations($source)->where('operation_key', $operationKey)
                ->whereIn('device_id', $devices->modelKeys())->get()->keyBy('device_id');
            $operations = [];

            foreach ($devices as $device) {
                if ($existing->has($device->id)) {
                    continue;
                }

                $packageId = $packagesByBarcode[$device->barcode];
                $before = $this->snapshot($device);
                $after = $this->withPackage($device, $this->receivedState($before, $source), $packageId, $packageId !== null, $packages->get($packageId));
                $operations[] = new DeviceStatusOperation([
                    'device_id' => $device->id,
                    'operation_type' => 'receipt',
                    'source_type' => $source->getMorphClass(),
                    'source_id' => $source->getKey(),
                    'operation_key' => $operationKey,
                    'previous_operation_id' => $device->currentStatusOperation->id,
                    'actor_id' => auth()->id(),
                    'before_state' => $before,
                    'after_state' => $after,
                ]);
            }

            $this->insertOperations($operations);

            if ($operations !== []) {
                $saved = $this->sourceOperations($source)->where('operation_key', $operationKey)
                    ->whereIn('device_id', array_map(fn (DeviceStatusOperation $operation): int => $operation->device_id, $operations))
                    ->get();
                $this->persistBatch($devices->keyBy('id'), $saved);
            }

            return $devices->modelKeys();
        });
    }

    /** @param array<string, mixed> $state @return array<string, mixed> */
    private function receivedState(array $state, Model $source): array
    {
        $state['status'] = DeviceStatusEnum::InStock->value;
        $state['active_order_id'] = null;
        $state['availability_source_type'] = $source->getMorphClass();
        $state['availability_source_id'] = $source->getKey();

        return $state;
    }

    /** @param list<string> $barcodes @return EloquentCollection<int, Device> */
    private function registerBatchLocked(array $barcodes, int $modelId): EloquentCollection
    {
        $devices = Device::query()->whereIn('barcode', $barcodes)->orderBy('id')->lockForUpdate()->get();
        $missing = array_values(array_diff($barcodes, $devices->pluck('barcode')->all()));

        if ($missing !== []) {
            $modelExists = Good::query()->whereKey($modelId)->exists();
            $rows = [];

            sort($missing, SORT_STRING);

            foreach ($missing as $barcode) {
                if ($barcode === '' || $this->modelResolver->detectModelId($barcode) !== $modelId || ! $modelExists) {
                    $this->fail("Не удалось определить товар по штрихкоду {$barcode}.");
                }

                $rows[] = (new Device([
                    'barcode' => $barcode,
                    'factory_number' => $barcode,
                    'model_id' => $modelId,
                    'status' => DeviceStatusEnum::Pending,
                ]))->updateTimestamps()->getAttributes();
            }

            foreach (array_chunk($rows, 500) as $chunk) {
                $this->insertUnlessBarcodeExists($chunk);
            }

            $devices = Device::query()->whereIn('barcode', $barcodes)->orderBy('id')->lockForUpdate()->get();

            foreach (array_diff($barcodes, $devices->pluck('barcode')->all()) as $barcode) {
                $this->fail("Не удалось зарегистрировать устройство {$barcode}.");
            }
        }

        foreach ($devices as $device) {
            if ($device->factory_number !== $device->barcode || (int) $device->model_id !== $modelId) {
                $this->fail("Штрихкод {$device->barcode} не соответствует заводскому номеру или текущему товару устройства.");
            }
        }

        return $devices;
    }

    /**
     * Only a concurrent registration of the same barcode may be skipped; any other
     * constraint violation, such as a stale devices_id_seq, must surface as an error.
     *
     * @param  list<array<string, mixed>>  $rows
     */
    private function insertUnlessBarcodeExists(array $rows): void
    {
        $query = Device::query()->toBase();
        $grammar = $query->getGrammar();

        $query->getConnection()->affectingStatement(
            $grammar->compileInsert($query, $rows).' on conflict ('.$grammar->columnize(['barcode']).') do nothing',
            $query->cleanBindings(Arr::flatten($rows, 1)),
        );
    }

    /** @param EloquentCollection<int, Device> $devices */
    private function baselineBatchLocked(EloquentCollection $devices): void
    {
        $devices->load('currentStatusOperation');
        $operations = [];
        $missing = [];

        foreach ($devices as $device) {
            if ($device->current_status_operation_id) {
                continue;
            }

            if (in_array($device->status, [DeviceStatusEnum::Reserved, DeviceStatusEnum::Sold], true)) {
                $device->setRelation('currentStatusOperation', $this->baselineLocked($device));

                continue;
            }

            $state = $this->snapshot($device);
            $operations[] = new DeviceStatusOperation([
                'device_id' => $device->id,
                'operation_type' => 'legacy_baseline',
                'source_type' => $device->getMorphClass(),
                'source_id' => $device->id,
                'operation_key' => 'legacy_baseline',
                'actor_id' => auth()->id(),
                'before_state' => $state,
                'after_state' => $state,
            ]);
            $missing[$device->id] = $device;
        }

        $this->insertOperations($operations);

        if ($missing !== []) {
            $baselines = DeviceStatusOperation::query()->whereIn('device_id', array_keys($missing))
                ->where('operation_type', 'legacy_baseline')->get();

            foreach ($baselines as $baseline) {
                $device = $missing[$baseline->device_id];
                $device->current_status_operation_id = $baseline->id;
                $device->setRelation('currentStatusOperation', $baseline);
            }
        }
    }

    /** @param list<DeviceStatusOperation> $operations */
    private function insertOperations(array $operations): void
    {
        foreach (array_chunk($operations, 500) as $chunk) {
            DeviceStatusOperation::query()->insert(array_map(
                fn (DeviceStatusOperation $operation): array => $operation->updateTimestamps()->getAttributes(),
                $chunk,
            ));
        }
    }

    /** @param EloquentCollection<int, Device> $devices @param EloquentCollection<int, DeviceStatusOperation> $operations */
    private function persistBatch(EloquentCollection $devices, EloquentCollection $operations): void
    {
        $rows = [];

        foreach ($operations as $operation) {
            $device = $devices->get($operation->device_id);
            $state = $operation->after_state;
            $rows[] = $device->forceFill([
                'status' => $state['status'],
                'active_order_id' => $state['active_order_id'],
                'device_package_id' => $state['device_package_id'],
                'model_id' => $state['model_id'],
                'current_status_operation_id' => $operation->id,
            ])->updateTimestamps()->getAttributes();
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            Device::query()->upsert($chunk, ['id'], ['status', 'active_order_id', 'device_package_id', 'model_id', 'current_status_operation_id', 'updated_at']);
        }
    }

    public function reserve(Device $device, Order $order, string $operationKey): DeviceStatusOperation
    {
        return $this->apply($device, $order, $operationKey, 'reservation', function (Device $locked, array $state) use ($order): array {
            if ($locked->status !== DeviceStatusEnum::InStock && ! ($locked->status === DeviceStatusEnum::Reserved && (int) $locked->active_order_id === $order->id)) {
                $this->fail("Устройство {$locked->barcode} недоступно для продажи.");
            }

            $state['status'] = DeviceStatusEnum::Reserved->value;
            $state['active_order_id'] = $order->id;

            return $state;
        });
    }

    public function sell(Device $device, Order $order, string $operationKey): DeviceStatusOperation
    {
        return $this->apply($device, $order, $operationKey, 'sale', function (Device $locked, array $state) use ($order): array {
            if ((int) $locked->active_order_id !== $order->id || ! in_array($locked->status, [DeviceStatusEnum::Reserved, DeviceStatusEnum::Sold], true)) {
                $this->fail("Устройство {$locked->barcode} не зарезервировано этим заказом.");
            }

            $state['status'] = DeviceStatusEnum::Sold->value;

            return $state;
        });
    }

    public function returnDevice(Device $device, DeviceReturn $return, string $operationKey): DeviceStatusOperation
    {
        return $this->apply($device, $return, $operationKey, 'return', function (Device $locked, array $state) use ($return): array {
            $state['status'] = ($return->is_resellable ? DeviceStatusEnum::InStock : DeviceStatusEnum::Defective)->value;
            $state['active_order_id'] = null;
            $state['availability_source_type'] = $return->getMorphClass();
            $state['availability_source_id'] = $return->id;

            return $state;
        });
    }

    public function writeOff(Device $device, OutFlow $outflow, string $operationKey): DeviceStatusOperation
    {
        return $this->apply($device, $outflow, $operationKey, 'writeoff', function (Device $locked, array $state): array {
            if (! $locked->status->canBeWrittenOff()) {
                $this->fail("Устройство {$locked->barcode} нельзя списать: статус «{$locked->status->label()}».");
            }

            $state['status'] = DeviceStatusEnum::WrittenOff->value;
            $state['active_order_id'] = null;

            return $state;
        });
    }

    public function recordInventorySale(Device $device, string $operationKey): DeviceStatusOperation
    {
        return $this->apply($device, $device, $operationKey, 'adjustment', function (Device $locked, array $state): array {
            if ($locked->status !== DeviceStatusEnum::InStock || $locked->active_order_id !== null
                || $locked->orderItems()->whereHas('order', fn ($query) => $query->whereNull('orders.deleted_at'))->exists()) {
                $this->fail("Устройство {$locked->barcode} нельзя подтвердить продажу по инвентаризации: проверьте статус и заказы.");
            }

            $state['status'] = DeviceStatusEnum::Sold->value;

            return $state;
        });
    }

    public function adjust(Device $device, DeviceStatusEnum $status, Model $source, string $operationKey): DeviceStatusOperation
    {
        return $this->apply($device, $source, $operationKey, 'adjustment', function (Device $locked, array $state) use ($status): array {
            if ($status !== $locked->status && in_array(DeviceStatusEnum::WrittenOff, [$status, $locked->status], true)) {
                $this->fail('Списание устройства оформляется и отменяется в разделе «Расход».');
            }

            if (in_array($status, [DeviceStatusEnum::Reserved, DeviceStatusEnum::Sold], true)) {
                if ($locked->status !== $status || ! $locked->active_order_id) {
                    $this->fail('Резерв и продажа устройства оформляются через заказ.');
                }
            } else {
                $state['active_order_id'] = null;
            }
            $state['status'] = $status->value;

            return $state;
        });
    }

    public function recordPlacement(Device $device, Model $source, string $operationKey, ?int $packageId, ?int $modelId = null): DeviceStatusOperation
    {
        return $this->apply($device, $source, $operationKey, 'placement', function (Device $locked, array $state) use ($packageId, $modelId): array {
            if ($modelId !== null) {
                if (! Good::query()->whereKey($modelId)->exists()) {
                    $this->fail('Товар устройства не найден.');
                }
                $state['model_id'] = $modelId;
            }

            return $this->withPackage($locked, $state, $packageId, true);
        });
    }

    public function moveToPackage(Device $device, ?int $packageId, string $operationKey): DeviceStatusOperation
    {
        return $this->apply($device, $device, $operationKey, 'placement', function (Device $locked, array $state) use ($packageId): array {
            if ($packageId !== null) {
                $package = DevicePackage::query()->lockForUpdate()->find($packageId);

                if ($package === null) {
                    throw ValidationException::withMessages(['device_package_id' => 'Выбранная коробка не найдена.']);
                }

                if ((int) $package->model_id !== (int) $locked->model_id) {
                    throw ValidationException::withMessages(['device_package_id' => 'Устройство должно относиться к товару коробки.']);
                }
            }

            $state['device_package_id'] = $packageId;

            return $state;
        });
    }

    /** @param list<int>|null $deviceIds */
    public function cancelSource(Model $source, ?array $deviceIds = null, string $reason = 'cancelled', ?array $operationIds = null): void
    {
        $source->getConnection()->transaction(function () use ($source, $deviceIds, $reason, $operationIds): void {
            $sourceQuery = $this->sourceOperations($source)
                ->when($operationIds !== null, fn ($query) => $query->whereKey($operationIds));
            $ids = $deviceIds ?? (clone $sourceQuery)->whereNull('cancelled_at')->pluck('device_id')->all();
            $devices = Device::query()->whereKey(array_unique($ids))->orderBy('id')->lockForUpdate()->get();
            $reversals = [];

            foreach ($devices as $device) {
                $active = $this->activeSourceHistory($device, clone $sourceQuery);
                if ($active->isEmpty()) {
                    continue;
                }

                $path = $this->rewindPath($device, $active);
                if ($path === null) {
                    $this->fail("Устройство {$device->barcode}: сначала отмените последующее действие.");
                }
                $reversals[] = [$device, $path];
            }

            foreach ($reversals as [$device, $path]) {
                $this->rewind($device, $path, $reason);
            }
        });
    }

    /**
     * Qurilmalarni buyurtmadan chiqarish.
     *
     * Iloji bo'lsa tarix orqaga o'raladi (`cancelSource` bilan bir xil). Agar
     * buyurtmadan keyin qurilmaga boshqa hujjatlar tegib ketgan bo'lsa (modul
     * almashtirish, kirim, qo'lda tuzatish), orqaga o'rash o'sha hujjatlarning
     * o'zgarishlarini jimgina bekor qilib yuborardi — bunday holatda tarix
     * saqlanadi va oldinga `release` operatsiyasi qo'shiladi.
     *
     * @param  list<int>  $deviceIds
     */
    public function detachFromOrder(Order $order, array $deviceIds, string $reason = 'order-detached'): void
    {
        $order->getConnection()->transaction(function () use ($order, $deviceIds, $reason): void {
            $devices = Device::query()->whereKey(array_unique($deviceIds))->orderBy('id')->lockForUpdate()->get();
            $operationKey = 'order-release:'.Str::uuid();

            foreach ($devices as $device) {
                $active = $this->activeSourceHistory($device, $this->sourceOperations($order));
                if ($active->isEmpty()) {
                    continue;
                }

                $path = $this->rewindPath($device, $active);

                if ($path !== null) {
                    $this->rewind($device, $path, $reason);

                    continue;
                }

                $this->release($device, $order, $operationKey, $reason);
            }
        });
    }

    /**
     * Buyurtmadan chiqarishni oldinga yozib qo'yadi: joriy holat (Товар, коробка,
     * kirim manbai) tegilmaydi, faqat qurilma shu buyurtmaga bog'liq bo'lsa
     * skladga qaytariladi.
     */
    private function release(Device $device, Order $order, string $operationKey, string $reason): void
    {
        $operation = $this->apply($device, $order, $operationKey, 'release', function (Device $locked, array $state) use ($order): array {
            if (in_array($locked->status, [DeviceStatusEnum::Reserved, DeviceStatusEnum::Sold], true)
                && (int) $locked->active_order_id === $order->id) {
                $state['status'] = DeviceStatusEnum::InStock->value;
                $state['active_order_id'] = null;
            }

            return $state;
        });

        $this->sourceOperations($order)
            ->where('device_id', $device->id)
            ->whereKeyNot($operation->id)
            ->whereNull('cancelled_at')
            ->update([
                'cancelled_at' => now(),
                'cancelled_by' => auth()->id(),
                'cancellation_reason' => $reason,
            ]);
    }

    private function sourceOperations(Model $source): Builder
    {
        return DeviceStatusOperation::query()
            ->where('source_type', $source->getMorphClass())
            ->where('source_id', $source->getKey())
            ->where('operation_type', '!=', 'legacy_baseline');
    }

    /** @return Collection<int, DeviceStatusOperation> */
    private function activeSourceHistory(Device $device, Builder $sourceQuery): Collection
    {
        $history = $sourceQuery->where('device_id', $device->id)->get();

        if ($history->isEmpty()) {
            $this->fail("Для устройства {$device->barcode} нет истории до этого документа. Требуется проверка старых данных.");
        }

        return $history->whereNull('cancelled_at');
    }

    /**
     * Hujjat operatsiyalari qurilma zanjirining eng ustida turgan bo'lsa, ularni
     * oxirgisidan boshlab qaytarish yo'lini beradi. Ustida boshqa hujjatning
     * operatsiyasi bo'lsa — `null`.
     *
     * @param  Collection<int, DeviceStatusOperation>  $active
     * @return list<DeviceStatusOperation>|null
     */
    private function rewindPath(Device $device, Collection $active): ?array
    {
        $remaining = $active->keyBy('id');
        $operation = $device->currentStatusOperation;
        $path = [];

        while ($operation && $remaining->has($operation->id)) {
            $path[] = $operation;
            $remaining->forget($operation->id);
            $operation = $operation->previousOperation;
        }

        return $remaining->isEmpty() ? $path : null;
    }

    /** @param list<DeviceStatusOperation> $path */
    private function rewind(Device $device, array $path, string $reason): void
    {
        foreach ($path as $operation) {
            $operation->update([
                'cancelled_at' => now(),
                'cancelled_by' => auth()->id(),
                'cancellation_reason' => $reason,
            ]);
        }

        $earliest = $path[array_key_last($path)];
        $this->persist($device, $earliest->before_state, $earliest->previous_operation_id);
    }

    public function rebuild(Device $device): Device
    {
        return $device->getConnection()->transaction(function () use ($device): Device {
            $locked = Device::query()->lockForUpdate()->findOrFail($device->id);
            $operation = $this->baselineLocked($locked);
            $this->persist($locked, $operation->after_state, $operation->id);

            return $locked;
        });
    }

    private function apply(Device $device, Model $source, string $operationKey, string $type, Closure $transition): DeviceStatusOperation
    {
        if (! $source->exists || $operationKey === '') {
            $this->fail('Для изменения статуса требуется сохранённый документ и ключ операции.');
        }

        return $device->getConnection()->transaction(function () use ($device, $source, $operationKey, $type, $transition): DeviceStatusOperation {
            $locked = Device::query()->lockForUpdate()->findOrFail($device->id);
            $previous = $this->baselineLocked($locked);
            $existing = DeviceStatusOperation::query()
                ->where('device_id', $locked->id)
                ->where('source_type', $source->getMorphClass())
                ->where('source_id', $source->getKey())
                ->where('operation_key', $operationKey)->first();
            if ($existing) {
                return $existing;
            }

            $locked->setRelation('currentStatusOperation', $previous);
            $before = $this->snapshot($locked);
            $after = $transition($locked, $before);
            $operation = DeviceStatusOperation::query()->create([
                'device_id' => $locked->id,
                'operation_type' => $type,
                'source_type' => $source->getMorphClass(),
                'source_id' => $source->getKey(),
                'operation_key' => $operationKey,
                'previous_operation_id' => $previous->id,
                'actor_id' => auth()->id(),
                'before_state' => $before,
                'after_state' => $after,
            ]);
            $this->persist($locked, $after, $operation->id);
            $device->setRawAttributes($locked->getAttributes(), true);
            $device->unsetRelations();

            return $operation;
        });
    }

    private function baselineLocked(Device $device): DeviceStatusOperation
    {
        if ($device->current_status_operation_id) {
            return $device->currentStatusOperation()->firstOrFail();
        }

        $state = $this->snapshot($device);
        if (in_array($device->status, [DeviceStatusEnum::Reserved, DeviceStatusEnum::Sold], true)) {
            $statuses = $device->status === DeviceStatusEnum::Sold
                ? [OrderStatusesEnum::COMPLETED]
                : [OrderStatusesEnum::NEW, OrderStatusesEnum::PROCESSING];
            $owners = Order::query()->whereIn('status', $statuses)
                ->whereHas('items.devices', fn ($query) => $query->where('devices.id', $device->id))
                ->limit(2)->pluck('id');
            if ($owners->count() === 1) {
                $state['active_order_id'] = (int) $owners->first();
            }
        }
        $operation = DeviceStatusOperation::query()->create([
            'device_id' => $device->id,
            'operation_type' => 'legacy_baseline',
            'source_type' => $device->getMorphClass(),
            'source_id' => $device->id,
            'operation_key' => 'legacy_baseline',
            'actor_id' => auth()->id(),
            'before_state' => $state,
            'after_state' => $state,
        ]);
        $this->persist($device, $state, $operation->id);

        return $operation;
    }

    /** @return array{status: int, active_order_id: ?int, device_package_id: ?int, model_id: int, availability_source_type: ?string, availability_source_id: ?int} */
    private function snapshot(Device $device): array
    {
        $previous = $device->currentStatusOperation?->after_state ?? [];

        return [
            'status' => $device->status->value,
            'active_order_id' => $device->active_order_id === null ? null : (int) $device->active_order_id,
            'device_package_id' => $device->device_package_id === null ? null : (int) $device->device_package_id,
            'model_id' => (int) $device->model_id,
            'availability_source_type' => $previous['availability_source_type'] ?? null,
            'availability_source_id' => $previous['availability_source_id'] ?? null,
        ];
    }

    /** @param array<string,mixed> $state @return array<string,mixed> */
    private function withPackage(Device $device, array $state, ?int $packageId, bool $attachPackage, ?DevicePackage $package = null): array
    {
        if (! $attachPackage) {
            return $state;
        }
        if ($device->device_package_id && $packageId && (int) $device->device_package_id !== $packageId) {
            $this->fail("Устройство {$device->barcode} уже связано с другой коробкой.");
        }
        if ($packageId !== null) {
            $package ??= DevicePackage::query()->findOrFail($packageId);
            if ((int) $package->model_id !== (int) $state['model_id']) {
                $this->fail("Товар устройства {$device->barcode} не соответствует коробке.");
            }
        }
        $state['device_package_id'] = $packageId;

        return $state;
    }

    /** @param array<string,mixed> $state */
    private function persist(Device $device, array $state, ?int $operationId): void
    {
        $device->forceFill([
            'status' => $state['status'],
            'active_order_id' => $state['active_order_id'],
            'device_package_id' => $state['device_package_id'],
            'model_id' => $state['model_id'],
            'current_status_operation_id' => $operationId,
        ])->saveQuietly();
        $device->unsetRelations();
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['devices' => $message]);
    }
}
