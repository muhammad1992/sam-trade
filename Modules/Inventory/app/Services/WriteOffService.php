<?php

namespace Modules\Inventory\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Inventory\Actions\CalculateWarehouseBalanceFromDate;
use Modules\Inventory\Models\OutFlow;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\DevicePackage;
use Modules\Trade\Models\DeviceReturn;
use Modules\Trade\Services\DeviceStatusService;

/**
 * Списание: write-offs by factory number and, for goods without one, by quantity.
 */
class WriteOffService
{
    public function __construct(private readonly DeviceStatusService $statuses) {}

    /**
     * Finds the devices behind a scanned factory number or box barcode.
     *
     * @return array{devices: list<array<string, mixed>>, rejected: list<array{barcode: string, reason: string}>}
     */
    public function scan(string $code): array
    {
        $code = trim($code);
        $codes = array_values(array_unique([$code, Str::upper($code)]));
        $devices = Device::query()->whereIn('barcode', $codes)->get();

        if ($devices->isEmpty()) {
            $devices = Device::query()->whereIn('factory_number', $codes)->get();
        }

        if ($devices->isEmpty()) {
            $package = DevicePackage::query()->whereIn('barcode', $codes)->first();

            if ($package === null) {
                return $this->rejectedScan($code, 'не найден в базе');
            }

            $devices = Device::query()->where('device_package_id', $package->id)->orderBy('barcode')->get();

            if ($devices->isEmpty()) {
                return $this->rejectedScan($code, 'в коробке нет устройств');
            }
        }

        [$available, $rejected] = $devices->partition(fn (Device $device): bool => $device->status->canBeWrittenOff());

        return [
            'devices' => $this->describe(new EloquentCollection($available->all())),
            'rejected' => $rejected->map(fn (Device $device): array => [
                'barcode' => $device->barcode,
                'reason' => 'статус «'.$device->status->label().'»',
            ])->values()->all(),
        ];
    }

    /**
     * Devices already written off by the document, for its edit form.
     *
     * @return list<array<string, mixed>>
     */
    public function documentDevices(OutFlow $outflow): array
    {
        return $outflow->devices()->orderBy('barcode')->get()
            ->map(fn (Device $device): array => $this->row($device, (bool) $device->pivot->affects_stock))
            ->all();
    }

    /**
     * Creates one write-off per good; balances are recalculated once for the whole request.
     *
     * @param  array{date: string, warehouse_id: int, note: ?string}  $attributes
     * @param  list<int>  $deviceIds
     * @param  list<array{item_id: int, amount: int}>  $items  Goods without factory numbers.
     * @return Collection<int, OutFlow>
     */
    public function create(array $attributes, array $deviceIds, array $items): Collection
    {
        return DB::transaction(function () use ($attributes, $deviceIds, $items): Collection {
            $devices = $this->lockDevices($deviceIds);
            $affectsStock = $this->stockEffects($devices);

            $outflows = OutFlow::withoutEvents(fn (): Collection => $devices->groupBy('model_id')
                ->map(function (EloquentCollection $group, int $itemId) use ($attributes, $affectsStock): OutFlow {
                    $outflow = OutFlow::query()->create([
                        ...$attributes,
                        'item_id' => $itemId,
                        'amount' => $group->filter(fn (Device $device): bool => $affectsStock[$device->id])->count(),
                    ]);
                    $this->attach($outflow, $group, $affectsStock);

                    return $outflow;
                })
                ->values()
                ->concat(collect($items)->map(fn (array $item): OutFlow => OutFlow::query()->create([...$attributes, ...$item]))));

            CalculateWarehouseBalanceFromDate::run($attributes['date']);

            return $outflows;
        });
    }

    /**
     * @param  array{date: string, warehouse_id: int, note: ?string}  $attributes
     * @param  list<int>  $deviceIds
     * @param  array{item_id: int, amount: int}|null  $item  Set only for a write-off by quantity.
     */
    public function update(OutFlow $outflow, array $attributes, array $deviceIds, ?array $item): OutFlow
    {
        return DB::transaction(function () use ($outflow, $attributes, $deviceIds, $item): OutFlow {
            $outflow = OutFlow::query()->lockForUpdate()->findOrFail($outflow->id);
            $currentIds = $outflow->devices()->pluck('devices.id')->all();

            if ($currentIds === []) {
                if ($item === null || $deviceIds !== []) {
                    $this->fail('Списание по количеству нельзя изменить на списание по заводским номерам. Создайте новое списание.');
                }

                $outflow->update([...$attributes, ...$item]);

                return $outflow;
            }

            if ($deviceIds === [] || $item !== null) {
                $this->fail('В списании должно остаться хотя бы одно устройство. Чтобы отменить его полностью, удалите списание.');
            }

            $removedIds = array_values(array_diff($currentIds, $deviceIds));

            if ($removedIds !== []) {
                $this->statuses->cancelSource($outflow, $removedIds, 'writeoff-revised');
                $outflow->devices()->detach($removedIds);
            }

            $added = $this->lockDevices(array_values(array_diff($deviceIds, $currentIds)));

            if ($added->contains(fn (Device $device): bool => (int) $device->model_id !== (int) $outflow->item_id)) {
                $this->fail('В это списание можно добавить устройства только того же товара.');
            }

            $this->attach($outflow, $added, $this->stockEffects($added));
            $outflow->update([
                ...$attributes,
                'amount' => $outflow->devices()->wherePivot('affects_stock', true)->count(),
            ]);

            return $outflow;
        });
    }

    /**
     * @param  EloquentCollection<int, Device>  $devices
     * @param  array<int, bool>  $affectsStock
     */
    private function attach(OutFlow $outflow, EloquentCollection $devices, array $affectsStock): void
    {
        $operationKey = 'writeoff:'.Str::uuid();

        foreach ($devices as $device) {
            $this->statuses->writeOff($device, $outflow, $operationKey);
        }

        $outflow->devices()->attach($devices->mapWithKeys(fn (Device $device): array => [
            $device->id => ['affects_stock' => $affectsStock[$device->id]],
        ])->all());
    }

    /**
     * @param  list<int>  $deviceIds
     * @return EloquentCollection<int, Device>
     */
    private function lockDevices(array $deviceIds): EloquentCollection
    {
        $devices = Device::query()->whereKey($deviceIds)->orderBy('id')->lockForUpdate()->get();

        if ($devices->count() !== count(array_unique($deviceIds))) {
            $this->fail('Некоторые устройства не найдены. Отсканируйте их заново.');
        }

        $unavailable = $devices->reject(fn (Device $device): bool => $device->status->canBeWrittenOff());

        if ($unavailable->isNotEmpty()) {
            $this->fail('Нельзя списать: '.$unavailable->take(5)
                ->map(fn (Device $device): string => "{$device->barcode} («{$device->status->label()}»)")
                ->implode(', ').($unavailable->count() > 5 ? ' и ещё '.($unavailable->count() - 5) : '').'.');
        }

        return $devices;
    }

    /**
     * Only resellable customer returns put quantity back in stock, so a device returned
     * as defective must not reduce the balance a second time.
     *
     * @param  EloquentCollection<int, Device>  $devices
     * @return array<int, bool>
     */
    private function stockEffects(EloquentCollection $devices): array
    {
        $returnType = (new DeviceReturn)->getMorphClass();
        $devices->loadMissing('currentStatusOperation');
        $defective = $devices->where('status', DeviceStatusEnum::Defective);
        $sourceTypes = $defective->mapWithKeys(fn (Device $device): array => [
            $device->id => $device->currentStatusOperation?->after_state['availability_source_type'] ?? null,
        ]);

        $returnIds = $defective->mapWithKeys(fn (Device $device): array => [
            $device->id => $sourceTypes->get($device->id) === $returnType
                ? $device->currentStatusOperation->after_state['availability_source_id']
                : null,
        ])->filter();
        $defectiveReturnIds = $returnIds->isEmpty() ? collect() : DeviceReturn::withTrashed()
            ->whereKey($returnIds->unique()->values())->where('is_resellable', false)->pluck('id');

        // Returns made before the status history was introduced have no recorded source.
        $legacyIds = $sourceTypes->filter(fn (?string $type): bool => $type === null)->keys();
        $legacyReturnedIds = $legacyIds->isEmpty() ? collect() : DeviceReturn::query()
            ->where('is_resellable', false)
            ->whereHas('devices', fn (Builder $query): Builder => $query->whereKey($legacyIds))
            ->with(['devices' => fn ($query) => $query->whereKey($legacyIds)])
            ->get()->flatMap->devices->pluck('id')->unique();

        return $devices->mapWithKeys(fn (Device $device): array => [
            $device->id => ! $defectiveReturnIds->contains($returnIds->get($device->id)) && ! $legacyReturnedIds->contains($device->id),
        ])->all();
    }

    /**
     * @param  EloquentCollection<int, Device>  $devices
     * @return list<array<string, mixed>>
     */
    private function describe(EloquentCollection $devices): array
    {
        $affectsStock = $this->stockEffects($devices);

        return $devices->map(fn (Device $device): array => $this->row($device, $affectsStock[$device->id]))->values()->all();
    }

    /**
     * @return array{id: int, barcode: string, item_id: int, defective: bool, affects_stock: bool}
     */
    private function row(Device $device, bool $affectsStock): array
    {
        return [
            'id' => $device->id,
            'barcode' => $device->barcode ?? $device->factory_number,
            'item_id' => (int) $device->model_id,
            'defective' => $device->status === DeviceStatusEnum::Defective,
            'affects_stock' => $affectsStock,
        ];
    }

    /**
     * @return array{devices: list<never>, rejected: list<array{barcode: string, reason: string}>}
     */
    private function rejectedScan(string $code, string $reason): array
    {
        return ['devices' => [], 'rejected' => [['barcode' => $code, 'reason' => $reason]]];
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['devices' => $message]);
    }
}
