<?php

namespace Modules\Trade\Services;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Modules\Inventory\Models\OutFlow;
use Modules\Inventory\Models\Receipt;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Enums\OrderStatusesEnum;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\DevicePackage;
use Modules\Trade\Models\DeviceReturn;
use Modules\Trade\Models\DeviceStatusOperation;
use Modules\Trade\Models\Good;
use Modules\Trade\Models\ModuleReplacement;
use Modules\Trade\Models\Order;
use Modules\Trade\Models\OrderItem;
use Modules\Trade\Models\StockConfirmation;

class DeviceHistoryService
{
    /**
     * @return Collection<int, array{at: CarbonInterface, type: string, label: string, details: ?string, document_date: ?CarbonInterface, status_from: ?DeviceStatusEnum, status_to: ?DeviceStatusEnum, actor_name: ?string, source: ?Model, source_deleted: bool, is_legacy: bool, cancelled_at: ?CarbonInterface, cancelled_by_name: ?string, cancellation_reason: ?string}>
     */
    public function timeline(Device $device): Collection
    {
        $operations = $this->operations($device);
        $states = $operations->flatMap(fn (DeviceStatusOperation $operation): array => [$operation->before_state, $operation->after_state]);
        $goods = Good::query()->whereKey($states->pluck('model_id')->filter()->unique())->pluck('name', 'id');
        $packages = DevicePackage::query()->whereKey($states->pluck('device_package_id')->filter()->unique())->pluck('barcode', 'id');
        $rows = $operations->map(function (DeviceStatusOperation $operation) use ($goods, $packages): array {
            $row = $this->operationRow($operation);
            if ($operation->operation_type === 'placement') {
                $row['details'] = $this->placementDetails($operation, $goods, $packages);
            }

            return $row + ['operation_id' => $operation->id];
        });
        $knownSources = $operations->mapWithKeys(fn (DeviceStatusOperation $operation): array => [
            $operation->source_type.':'.$operation->source_id => true,
        ]);
        $addLegacy = function (Model $source, string $type, mixed $at, ?string $details = null, ?string $actor = null) use ($rows, $knownSources): void {
            if (! $knownSources->has($source->getMorphClass().':'.$source->getKey())) {
                $row = $this->documentRow($source, $type, $at, $actor);
                if ($details !== null) {
                    $row['details'] = $details;
                }
                $rows->push($row + ['operation_id' => 0]);
                $knownSources->put($source->getMorphClass().':'.$source->getKey(), true);
            }
        };

        $receipts = $device->receipts()->withTrashed()->with('warehouse')->get();
        foreach ($receipts as $receipt) {
            $addLegacy($receipt, 'receipt', $receipt->pivot->created_at);
        }
        $items = $device->orderItems()->withTrashed()->with('order.customer')->get();
        foreach ($items as $item) {
            if ($item->order !== null) {
                $addLegacy($item->order, $item->order->status === OrderStatusesEnum::COMPLETED ? 'sale' : 'reservation', $item->pivot->created_at);
            }
        }
        $returns = DeviceReturn::withTrashed()
            ->whereHas('devices', fn (Builder $query): Builder => $query->whereKey($device->id))
            ->with(['devices' => fn (Builder|Relation $query): Builder|Relation => $query->whereKey($device->id)])
            ->get();
        foreach ($returns as $return) {
            $addLegacy($return, 'return', $return->devices->first()->pivot->created_at);
        }
        $replacements = $device->moduleReplacements()->with([
            'replacement' => fn (Builder|Relation $query): Builder|Relation => $query->withTrashed()->with('creator'),
            'fromModel', 'toModel',
        ])->get();
        foreach ($replacements as $replacement) {
            if ($replacement->replacement !== null) {
                $addLegacy($replacement->replacement, 'placement', $replacement->created_at,
                    ($replacement->fromModel?->name ?? '—').' → '.($replacement->toModel?->name ?? '—'),
                    $replacement->replacement->creator?->name);
            }
        }

        return $rows->sortBy([['at', 'desc'], ['operation_id', 'desc']])->values()->map(function (array $row): array {
            unset($row['operation_id']);

            return $row;
        });
    }

    /** @return array{source: Receipt, actor_name: ?string, at: ?CarbonInterface}|null */
    public function latestReceipt(Device $device): ?array
    {
        $operations = $this->operations($device);
        $operation = $operations->first(fn (DeviceStatusOperation $operation): bool => $operation->operation_type === 'receipt'
            && $operation->cancelled_at === null && $operation->source instanceof Receipt);
        if ($operation !== null) {
            return ['source' => $operation->source, 'actor_name' => $operation->actor?->name, 'at' => $operation->created_at];
        }
        $knownIds = $operations->filter(fn (DeviceStatusOperation $operation): bool => $operation->source_type === (new Receipt)->getMorphClass())->pluck('source_id');
        $receipt = $device->receipts()->withTrashed()->with('warehouse')->whereNotIn('receipts.id', $knownIds)->latest('date')->first();

        return $receipt === null ? null : ['source' => $receipt, 'actor_name' => null, 'at' => null];
    }

    /** @return array{source: Order, actor_name: ?string, at: ?CarbonInterface}|null */
    public function currentSale(Device $device): ?array
    {
        if ($device->active_order_id === null) {
            return null;
        }
        $device->loadMissing(['activeOrder' => fn (Builder|Relation $query): Builder|Relation => $query->withTrashed()->with('customer')]);
        $order = $device->activeOrder;
        if ($order === null) {
            return null;
        }
        $operations = $this->operations($device)->filter(fn (DeviceStatusOperation $operation): bool => $operation->source_type === $order->getMorphClass()
            && (int) $operation->source_id === $order->id && $operation->cancelled_at === null);
        $operation = $operations->firstWhere('operation_type', 'sale') ?? $operations->firstWhere('operation_type', 'reservation');

        return ['source' => $order, 'actor_name' => $operation?->actor?->name, 'at' => $operation?->created_at];
    }

    /** @return Collection<int, DeviceStatusOperation> */
    private function operations(Device $device): Collection
    {
        $device->loadMissing(['statusOperations' => fn (Builder|Relation $query): Builder|Relation => $query
            ->orderByDesc('created_at')->orderByDesc('id')->with([
                'actor', 'cancelledBy',
                'source' => fn (MorphTo $source): MorphTo => $source->withTrashed()->morphWith([
                    Receipt::class => ['warehouse'],
                    OutFlow::class => ['warehouse'],
                    Order::class => ['customer'],
                    OrderItem::class => ['order.customer'],
                    StockConfirmation::class => ['package'],
                ]),
            ])]);

        return $device->statusOperations;
    }

    private function operationRow(DeviceStatusOperation $operation): array
    {
        return [
            'at' => $operation->created_at,
            'type' => $operation->operation_type,
            'label' => $this->label($operation->operation_type, $operation->source),
            'details' => $this->documentDetails($operation->source),
            'document_date' => $operation->source?->date,
            'status_from' => isset($operation->before_state['status']) ? DeviceStatusEnum::tryFrom((int) $operation->before_state['status']) : null,
            'status_to' => isset($operation->after_state['status']) ? DeviceStatusEnum::tryFrom((int) $operation->after_state['status']) : null,
            'actor_name' => $operation->actor?->name,
            'source' => $operation->source,
            'source_deleted' => $operation->source?->getAttribute('deleted_at') !== null,
            'is_legacy' => false,
            'cancelled_at' => $operation->cancelled_at,
            'cancelled_by_name' => $operation->cancelledBy?->name,
            'cancellation_reason' => $operation->cancellation_reason,
        ];
    }

    private function documentRow(Model $source, string $type, mixed $at, ?string $actor): array
    {
        return [
            'at' => Carbon::parse($at ?? $source->date ?? $source->created_at),
            'type' => $type,
            'label' => $this->label($type, $source),
            'details' => $this->documentDetails($source),
            'document_date' => $source->date,
            'status_from' => null,
            'status_to' => null,
            'actor_name' => $actor,
            'source' => $source,
            'source_deleted' => $source->getAttribute('deleted_at') !== null,
            'is_legacy' => true,
            'cancelled_at' => null,
            'cancelled_by_name' => null,
            'cancellation_reason' => null,
        ];
    }

    private function label(string $type, ?Model $source): string
    {
        return match ($type) {
            'receipt' => 'Приход',
            'confirmation' => 'Подтверждение наличия',
            'reservation' => 'Резерв',
            'sale' => 'Продажа',
            'release' => 'Снятие с продажи',
            'return' => 'Возврат',
            'writeoff' => 'Списание',
            'adjustment' => 'Ручное изменение статуса',
            'inventory_shortage' => 'Не найдено при инвентаризации',
            'placement' => $source instanceof ModuleReplacement ? 'Замена модуля' : 'Изменение коробки / товара',
            'legacy_baseline' => 'Начальное состояние (перенос истории)',
            default => $type,
        };
    }

    private function documentDetails(?Model $source): ?string
    {
        return match (true) {
            $source instanceof Receipt, $source instanceof OutFlow => $source->warehouse?->name,
            $source instanceof Order => $source->customer?->name,
            $source instanceof DeviceReturn => $source->returner_name.' · '.($source->is_resellable ? 'Годен' : 'Брак'),
            $source instanceof StockConfirmation => $source->package?->barcode,
            default => null,
        };
    }

    private function placementDetails(DeviceStatusOperation $operation, Collection $goods, Collection $packages): ?string
    {
        $changes = [];
        foreach (['model_id', 'device_package_id'] as $field) {
            $before = $operation->before_state[$field] ?? null;
            $after = $operation->after_state[$field] ?? null;
            if ($before === $after) {
                continue;
            }
            $names = $field === 'model_id' ? $goods : $packages;
            $empty = $field === 'model_id' ? '—' : 'Без коробки';
            $changes[] = ($names[$before] ?? $empty).' → '.($names[$after] ?? $empty);
        }

        return $changes === [] ? null : implode(' · ', $changes);
    }
}
