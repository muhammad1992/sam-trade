<?php

namespace Modules\Trade\Actions;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Enums\OrderStatusesEnum;
use Modules\Trade\Models\Device;

class RecalculateDeviceStatuses
{
    use AsAction;

    public string $commandSignature = 'trade:recalculate-device-statuses';

    public string $commandDescription = 'Recalculate device statuses from orders (status) and receipts';

    /**
     * Qurilma statusini order statusi va receipt asosida qayta hisoblash:
     *   - COMPLETED buyurtmadagi  -> Sold
     *   - NEW/PROCESSING buyurtmadagi -> Reserved (band)
     *   - faqat приходда (orderda yo'q) -> InStock
     *   - hech qayerda -> Pending
     * Defective/Returned — qo'lda qo'yilgan holatlar, ular o'zgartirilmaydi.
     *
     * @param  list<int>|null  $deviceIds  null bo'lsa — barcha qurilmalar; aks holda faqat shu id'lar.
     * @return array{sold: int, reserved: int, in_stock: int, pending: int}
     */
    public function handle(?array $deviceIds = null): array
    {
        $orderDevices = fn () => DB::table('order_item_devices as oid')
            ->join('order_items as oi', 'oi.id', '=', 'oid.order_item_id')
            ->join('orders as o', 'o.id', '=', 'oi.order_id')
            ->whereNull('oi.deleted_at')
            ->whereNull('o.deleted_at')
            ->when($deviceIds !== null, fn ($q) => $q->whereIn('oid.device_id', $deviceIds));

        // COMPLETED buyurtmadagi qurilmalar -> Sold
        $soldIds = $orderDevices()
            ->where('o.status', OrderStatusesEnum::COMPLETED->value)
            ->pluck('oid.device_id')
            ->unique();

        // Aktiv (NEW/PROCESSING) buyurtmadagi qurilmalar -> Reserved (Sold'dan tashqari)
        $reservedIds = $orderDevices()
            ->whereIn('o.status', [OrderStatusesEnum::NEW->value, OrderStatusesEnum::PROCESSING->value])
            ->pluck('oid.device_id')
            ->unique()
            ->diff($soldIds);

        // Приходда bor, lekin aktiv/yakunlangan buyurtmada yo'q -> InStock
        $inStockIds = DB::table('receipt_devices')
            ->when($deviceIds !== null, fn ($q) => $q->whereIn('device_id', $deviceIds))
            ->pluck('device_id')
            ->unique()
            ->diff($soldIds)
            ->diff($reservedIds);

        return [
            'sold' => $this->apply($soldIds, DeviceStatusEnum::Sold),
            'reserved' => $this->apply($reservedIds, DeviceStatusEnum::Reserved),
            'in_stock' => $this->apply($inStockIds, DeviceStatusEnum::InStock),
            'pending' => $this->applyPending($soldIds->merge($reservedIds)->merge($inStockIds), $deviceIds),
        ];
    }

    /**
     * Berilgan id'larni berilgan statusga o'tkazish (Defective/Returned'ga tegmasdan).
     */
    private function apply(Collection $ids, DeviceStatusEnum $status): int
    {
        if ($ids->isEmpty()) {
            return 0;
        }

        return Device::query()
            ->whereIn('id', $ids->all())
            ->where('status', '!=', $status)
            ->whereNotIn('status', [DeviceStatusEnum::Defective->value, DeviceStatusEnum::Returned->value])
            ->update(['status' => $status]);
    }

    /**
     * Hech qayerda bog'lanmagan qurilmalarni Pending qilish (scope ichida).
     */
    private function applyPending(Collection $known, ?array $deviceIds): int
    {
        return Device::query()
            ->when($deviceIds !== null, fn ($q) => $q->whereIn('id', $deviceIds))
            ->whereNotIn('id', $known->isEmpty() ? [0] : $known->all())
            ->where('status', '!=', DeviceStatusEnum::Pending)
            ->whereNotIn('status', [DeviceStatusEnum::Defective->value, DeviceStatusEnum::Returned->value])
            ->update(['status' => DeviceStatusEnum::Pending]);
    }

    public function asCommand($command): void
    {
        $command->info('Recalculating device statuses...');

        $result = $this->handle();

        $command->info("Sold={$result['sold']}, Reserved={$result['reserved']}, InStock={$result['in_stock']}, Pending={$result['pending']}");
        $command->info('✓ Device statuses recalculated');
    }
}
