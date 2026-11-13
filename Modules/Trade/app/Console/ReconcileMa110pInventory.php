<?php

namespace Modules\Trade\Console;

use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Enums\OrderStatusesEnum;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\DeviceStatusOperation;
use Modules\Trade\Models\Good;
use Modules\Trade\Models\Order;
use Modules\Trade\Models\OrderItem;
use Modules\Trade\Services\DeviceStatusService;

class ReconcileMa110pInventory extends Command
{
    public const array REMAINING = [
        '021260458013',
        '021260450925',
        '021260450924',
        '021260450921',
        '021260450912',
        '021260450911',
        '021260454561',
        '021260454560',
        '021260454559',
        '021260454556',
        '021260454555',
        '021260454554',
        '021260454550',
        '021260454548',
        '021260454547',
        '021260454545',
        '021260454544',
        '021260454484',
    ];

    public const array MISSING = [
        '021250427805',
        '021250427913',
        '021250427936',
        '021250427937',
        '021250427938',
        '021250427939',
        '021250427941',
        '021250427943',
        '021260456777',
        '021260456918',
        '021260457017',
        '021260457217',
        '021260457302',
        '021260457304',
        '021260457305',
        '021260457309',
        '021260457310',
        '021260457311',
        '021260457312',
        '021260457313',
        '021260457314',
        '021260460178',
        '021260460871',
        '021260464793',
        '021260465771',
        '021260465854',
        '021260465862',
        '021260465874',
        '021260465875',
        '021260465889',
        '021260465890',
        '021260465891',
        '021260465892',
        '021260465893',
        '021260465895',
        '021260465897',
        '021260465898',
        '021260465899',
        '021260465931',
        '021260465933',
        '021260465934',
        '021260465935',
        '021260465936',
        '021260465937',
        '021260465938',
        '021260465939',
        '021260465940',
        '021260465941',
        '021260465942',
        '021260465943',
        '021260465961',
        '021260465963',
        '021260465964',
        '021260465965',
        '021260465967',
        '021260465968',
        '021260465970',
        '021260465972',
        '021260465973',
        '021260465974',
        '021260465975',
        '021260465989',
        '021260466011',
        '021260466014',
        '021260466015',
        '021260466018',
        '021260466021',
        '021260466022',
        '021260466023',
        '021260466024',
        '021260466025',
        '021260466026',
        '021260466027',
        '021260466028',
        '021260466057',
        '021260466058',
        '021260466059',
        '021260466062',
        '021260466064',
        '021260466070',
        '021260466075',
        '021260466077',
        '021260466078',
        '021260466081',
        '021260466085',
        '021260466089',
        '021260466094',
        '021260466121',
        '021260466122',
        '021260466124',
        '021260466146',
        '021260466147',
        '021260466148',
        '021260466149',
        '021260466152',
        '021260466153',
    ];

    public const string SOLD = '021260466748';

    private const string OPERATION_KEY = 'ma110p-inventory-2026-11-13';

    protected $signature = 'trade:reconcile-ma110p-inventory {--apply : Apply the audited 13 November 2026 device reconciliation}';

    protected $description = 'Preview or apply the fixed MA110P inventory snapshot without changing accounting documents';

    public function handle(DeviceStatusService $statuses): int
    {
        try {
            return (new Device)->getConnection()->transaction(function () use ($statuses): int {
                $order = Order::withTrashed()->lockForUpdate()->find(1147);
                OrderItem::withTrashed()->where('order_id', 1147)->orderBy('id')->lockForUpdate()->get();
                $numbers = [...self::REMAINING, ...self::MISSING, self::SOLD];
                $devices = Device::query()->whereIn('factory_number', $numbers)
                    ->orderBy('id')->lockForUpdate()->get();

                $this->ensure($devices->count() === count($numbers)
                    && $devices->pluck('factory_number')->unique()->count() === count($numbers),
                    'The inventory snapshot is incomplete or contains duplicate factory numbers.');

                $keys = [self::OPERATION_KEY.':missing', self::OPERATION_KEY.':reserve', self::OPERATION_KEY.':sale'];
                $recorded = DeviceStatusOperation::query()->whereIn('device_id', $devices->modelKeys())
                    ->whereIn('operation_key', $keys)->count();

                if ($recorded === count(self::MISSING) + 2) {
                    $this->info('This inventory snapshot was already applied. No changes made.');

                    return self::SUCCESS;
                }

                $this->ensure($recorded === 0, 'Partial reconciliation history found. Review it before continuing.');
                $this->validateSnapshot($devices, $order);

                $this->table(['Factory number', 'Action'], [
                    ...array_map(fn (string $number): array => [$number, 'Unknown: not found during inventory'], self::MISSING),
                    [self::SOLD, 'Sold: restore link to completed order #1147'],
                ]);
                $this->info('Keep in stock: 18; mark unknown: 96; restore sold: 1.');

                if (! $this->option('apply')) {
                    $this->info('Preview only. Use --apply to record these changes.');

                    return self::SUCCESS;
                }

                /** @var Collection<string, Device> $byNumber */
                $byNumber = $devices->keyBy('factory_number');
                foreach (self::MISSING as $number) {
                    $statuses->markMissing($byNumber->get($number), self::OPERATION_KEY.':missing');
                }

                $sold = $byNumber->get(self::SOLD);
                $statuses->reserve($sold, $order, self::OPERATION_KEY.':reserve');
                $statuses->sell($sold, $order, self::OPERATION_KEY.':sale');

                $this->info('Applied. Orders, payments, debts and warehouse quantities were not changed.');

                return self::SUCCESS;
            }, 3);
        } catch (ValidationException $exception) {
            $this->error(collect($exception->errors())->flatten()->implode(' '));

            return self::FAILURE;
        }
    }

    /** @param Collection<int, Device> $devices */
    private function validateSnapshot(Collection $devices, ?Order $order): void
    {
        $this->ensure(Good::query()->whereKey(1)->where('name', '1-Фазный MA110P')->exists(),
            'Product #1 does not match the audited MA110P model.');
        $this->ensure($order !== null && ! $order->trashed() && $order->status === OrderStatusesEnum::COMPLETED,
            'Order #1147 must still exist and be completed.');

        $devices->load(['orderItems' => fn ($query) => $query
            ->whereHas('order', fn ($orders) => $orders->whereNull('orders.deleted_at'))]);

        foreach ($devices as $device) {
            $this->ensure($device->model_id === 1 && $device->barcode === $device->factory_number
                && $device->status === DeviceStatusEnum::InStock && $device->active_order_id === null,
                "Device {$device->factory_number} no longer matches the audited stock state.");

            if ($device->factory_number === self::SOLD) {
                $this->ensure($device->orderItems->count() === 1,
                    '021260466748 must have exactly one active sale line.');
                $item = $device->orderItems->sole();
                $this->ensure($item->order_id === 1147 && $item->item_id === 1 && (float) $item->amount === 1.0,
                    'The existing sale line for 021260466748 has changed.');
            } else {
                $this->ensure($device->orderItems->isEmpty(),
                    "Device {$device->factory_number} is linked to an active order.");
            }
        }
    }

    private function ensure(bool $condition, string $message): void
    {
        if (! $condition) {
            throw ValidationException::withMessages(['inventory' => $message]);
        }
    }
}
