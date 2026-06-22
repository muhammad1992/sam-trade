<?php

namespace Modules\Trade\Services;

use Illuminate\Support\Facades\DB;
use Modules\Trade\Actions\RecalculateDeviceStatuses;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\DeviceReturn;

/**
 * Возврат hujjatining qurilma-status effekti.
 * Pul (расход) tomoni device_return_payments + DeviceReturnPaymentObserver
 * orqali alohida boshqariladi.
 */
class DeviceReturnService
{
    /**
     * Qurilmalarni eski sotuvning dona-bog'lanishidan uzib, statusni belgilash:
     * годен -> "В наличии" (приходга qarab qayta hisoblanadi),
     * брак -> "Брак" (yopishqoq status).
     *
     * Qurilmalar avval hujjatga bog'langan bo'lishi kerak (devices()->sync(...)).
     */
    public function applyDeviceStatuses(DeviceReturn $return): void
    {
        DB::transaction(function () use ($return): void {
            $deviceIds = $this->deviceIds($return);
            if ($deviceIds === []) {
                return;
            }

            // Qatorlarni qulflaymiz — ikki parallel возврат to'qnashmaydi.
            Device::whereIn('id', $deviceIds)->lockForUpdate()->get();

            // Eski sotuvning dona-bog'lanishini uzamiz (zakaz summasi/mijoz
            // hisobiga tegmaydi) — dona endi o'sha sotuvga tegishli emas.
            DB::table('order_item_devices')->whereIn('device_id', $deviceIds)->delete();

            if ($return->is_resellable) {
                // Годен: oldin брак qilingan bo'lsa (masalan edit'da), yopishqoq
                // Брак/Возврат statusini tozalaymiz, so'ng приходга qarab qayta hisoblanadi.
                Device::whereIn('id', $deviceIds)
                    ->whereIn('status', [DeviceStatusEnum::Defective->value, DeviceStatusEnum::Returned->value])
                    ->update(['status' => DeviceStatusEnum::InStock]);

                RecalculateDeviceStatuses::run($deviceIds);

                return;
            }

            Device::whereIn('id', $deviceIds)->update(['status' => DeviceStatusEnum::Defective]);
        });
    }

    /**
     * Hujjat o'chirilganda qurilma statuslarini qayta hisoblash
     * (band/Брак holatidan bo'shatish — Брак yopishqoq bo'lib qoladi).
     */
    public function revertDeviceStatuses(DeviceReturn $return): void
    {
        DB::transaction(function () use ($return): void {
            $deviceIds = $this->deviceIds($return);
            if ($deviceIds === []) {
                return;
            }

            Device::whereIn('id', $deviceIds)->lockForUpdate()->get();
            RecalculateDeviceStatuses::run($deviceIds);
        });
    }

    /**
     * @return list<int>
     */
    private function deviceIds(DeviceReturn $return): array
    {
        return $return->devices()->pluck('devices.id')->all();
    }
}
