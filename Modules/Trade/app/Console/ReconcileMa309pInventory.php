<?php

namespace Modules\Trade\Console;

use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;
use Modules\Inventory\Models\Receipt;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Enums\OrderStatusesEnum;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\Good;
use Modules\Trade\Models\Order;
use Modules\Trade\Models\OrderItem;

class ReconcileMa309pInventory extends Command
{
    public const array OLD_STOCK = [
        '023250122613',
        '023250122615',
        '023250122616',
        '023250122618',
        '023250122622',
        '023250122623',
        '023250128608',
        '023250128609',
        '023250128610',
        '023250128611',
        '023250128612',
        '023250128613',
        '023250128636',
        '023250128644',
        '023250128658',
        '023250128659',
        '023250128663',
        '023250128665',
        '023250128928',
        '023250128933',
        '023250128934',
        '023250128935',
        '023250128936',
        '023250128937',
        '023250128942',
        '023250128946',
        '023250128947',
        '023250128948',
        '023250128952',
        '023250128953',
        '023250128954',
        '023250128955',
        '023250128956',
        '023250128957',
        '023250128958',
        '023250128959',
        '023250128961',
        '023250128973',
        '023250128976',
        '023250128979',
        '023250128981',
        '023250128982',
        '023250128999',
        '023250129001',
        '023250129002',
        '023250129003',
        '023250129004',
        '023250129005',
        '023250129006',
        '023250129007',
        '023250129008',
        '023250129009',
        '023250129010',
        '023250129011',
        '023250129012',
        '023250129013',
        '023250129015',
        '023250129016',
        '023250129017',
        '023250129018',
        '023250129021',
        '023250129022',
        '023250129023',
        '023250129024',
        '023250129026',
        '023250129027',
        '023250131416',
        '023250131417',
        '023250131419',
        '023250131427',
        '023250131429',
        '023250131432',
        '023250131476',
        '023250131494',
        '023250131496',
        '023250131497',
        '023250131498',
        '023250131500',
        '023250131918',
        '023250131953',
        '023250131956',
        '023250131960',
        '023250131962',
        '023250131965',
        '023250131967',
        '023250131968',
        '023250131982',
        '023250131983',
        '023250131985',
        '023250131986',
        '023250131988',
        '023250131994',
        '023250132001',
        '023250132003',
        '023250132009',
        '023250132010',
        '023250132011',
        '023250132012',
        '023250132014',
        '023250132017',
        '023250132021',
        '023250132022',
        '023250132023',
        '023250132024',
        '023250132026',
        '023250132027',
        '023250132041',
        '023250132044',
        '023250132045',
        '023250132046',
        '023250132047',
        '023250132048',
        '023250132049',
        '023250132050',
        '023250132051',
        '023250132052',
        '023250132053',
        '023250132057',
        '023250132058',
        '023250132059',
        '023250132060',
        '023250132259',
        '023250132278',
        '023250132279',
        '023250132280',
        '023250132283',
        '023250132285',
        '023250132286',
        '023250132288',
        '023250132341',
        '023250132342',
        '023250132343',
        '023250132344',
        '023250133015',
        '023250133016',
        '023250133017',
        '023250133018',
        '023250133019',
        '023250133020',
        '023250136905',
    ];

    protected $signature = 'trade:reconcile-ma309p-inventory {--apply : Correct the audited stock from before receipt #337 to sold}';

    protected $description = 'Reconcile old MA309P availability while preserving the 12 November receipt and accounting';

    public function handle(): int
    {
        try {
            return (new Device)->getConnection()->transaction(function (): int {
                $receipt = Receipt::query()->lockForUpdate()->find(337);
                $this->ensure($receipt !== null && $receipt->item_id === 11
                    && $receipt->date->toDateString() === '2026-11-12' && $receipt->amount === 312,
                    'Receipt #337 must be the active 312-device MA309P receipt dated 12 November 2026.');
                $this->ensure(Good::query()->whereKey(11)->where('name', '80А 3-Фазный MA309P')->exists(),
                    'Product #11 does not match the audited MA309P model.');
                $receiptIds = $receipt->activeDeviceIds();
                $this->ensure(count($receiptIds) === 312, 'The serial-number membership of receipt #337 has changed.');

                Order::query()->whereHas('items.devices', fn ($query) => $query->whereIn('factory_number', self::OLD_STOCK))
                    ->orderBy('id')->lockForUpdate()->get();
                OrderItem::query()->whereHas('devices', fn ($query) => $query->whereIn('factory_number', self::OLD_STOCK))
                    ->orderBy('id')->lockForUpdate()->get();
                $devices = Device::query()->whereIn('factory_number', self::OLD_STOCK)->orderBy('id')
                    ->lockForUpdate()->withCount('statusOperations')->get();
                $this->ensure($devices->count() === 140 && $devices->pluck('factory_number')->unique()->count() === 140,
                    'The audited 140-device snapshot is incomplete or contains duplicate serial numbers.');
                $devices->load(['currentStatusOperation', 'orderItems' => fn ($query) => $query
                    ->whereHas('order', fn ($orders) => $orders->whereNull('orders.deleted_at'))->with('order')]);

                $changes = [];
                foreach ($devices as $device) {
                    $this->ensure($device->model_id === 11 && $device->barcode === $device->factory_number
                        && ! in_array($device->id, $receiptIds, true),
                        "Device {$device->factory_number} does not match the old-stock snapshot.");

                    if ($device->status === DeviceStatusEnum::Sold) {
                        continue;
                    }

                    $this->ensure($device->status === DeviceStatusEnum::InStock && $device->active_order_id === null
                        && $device->created_at->lt($receipt->date) && $device->updated_at->lt($receipt->date),
                        "Device {$device->factory_number} changed after the audited cutoff; review it manually.");
                    $orders = $device->orderItems->pluck('order')->unique('id');
                    $this->ensure($orders->count() <= 1 && $orders->every(fn (Order $order): bool => $order->status === OrderStatusesEnum::COMPLETED && $order->date->lt($receipt->date)),
                        "Device {$device->factory_number} has conflicting or unfinished sales.");

                    $operation = $device->currentStatusOperation;
                    $this->ensure(($operation === null && $device->status_operations_count === 0)
                        || ($operation !== null && $operation->device_id === $device->id
                            && $operation->source_type === $device->getMorphClass() && $operation->source_id === $device->id
                            && $operation->operation_type === 'legacy_baseline' && $operation->cancelled_at === null
                            && $operation->created_at->lt($receipt->date)
                            && $operation->after_state['status'] === DeviceStatusEnum::InStock->value),
                        "Device {$device->factory_number} has newer or inconsistent operation history.");
                    $changes[] = [$device, $orders->first()?->id];
                }

                $linked = count(array_filter($changes, fn (array $change): bool => $change[1] !== null));
                $count = count($changes);
                $this->info("Mark sold: {$count}; linked to completed orders: {$linked}. Receipt #337 is preserved.");

                if (! $this->option('apply') || $count === 0) {
                    $this->info($count === 0 ? 'Nothing to change.' : 'Preview only. Use --apply to correct these devices.');

                    return self::SUCCESS;
                }

                foreach ($changes as [$device, $orderId]) {
                    $operation = $device->currentStatusOperation;
                    if ($operation !== null) {
                        $state = $operation->after_state;
                        $state['status'] = DeviceStatusEnum::Sold->value;
                        $state['active_order_id'] = $orderId;
                        $operation->update(['after_state' => $state]);
                    }
                    Device::query()->whereKey($device->id)->update([
                        'status' => DeviceStatusEnum::Sold->value,
                        'active_order_id' => $orderId,
                    ]);
                }
                $this->info("Applied: {$count} devices marked sold. No history or accounting documents added.");

                return self::SUCCESS;
            }, 3);
        } catch (ValidationException $exception) {
            $this->error(collect($exception->errors())->flatten()->implode(' '));

            return self::FAILURE;
        }
    }

    private function ensure(bool $condition, string $message): void
    {
        if (! $condition) {
            throw ValidationException::withMessages(['inventory' => $message]);
        }
    }
}
