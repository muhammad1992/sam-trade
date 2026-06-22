<?php

namespace Modules\Inventory\Observers;

use Modules\Inventory\Actions\CalculateWarehouseBalanceFromDate;
use Modules\Inventory\Models\Receipt;
use Modules\Trade\Actions\RecalculateDeviceStatuses;

class ReceiptObserver
{
    public function created(Receipt $receipt): void
    {
        CalculateWarehouseBalanceFromDate::run($receipt->date->format('Y-m-d'));
    }

    /**
     * Приход o'chirilishidan OLDIN bog'langan qurilmalarni uzamiz.
     * receipt_devices.receipt_id FK RESTRICT bo'lgani uchun, pivot uzilmasa
     * receipt'ni o'chirib bo'lmaydi (receipts hard-delete qilinadi — SoftDeletes yo'q).
     * Uzilgach qurilma statuslari qayta hisoblanadi (приходдан chiqib -> Ожидается).
     */
    public function deleting(Receipt $receipt): void
    {
        $deviceIds = $receipt->devices()->pluck('devices.id')->all();

        $receipt->devices()->detach();

        if ($deviceIds !== []) {
            RecalculateDeviceStatuses::run($deviceIds);
        }
    }

    public function updated(Receipt $receipt): void
    {
        CalculateWarehouseBalanceFromDate::run($receipt->date->format('Y-m-d'));
    }

    public function deleted(Receipt $receipt): void
    {
        CalculateWarehouseBalanceFromDate::run($receipt->date->format('Y-m-d'));
    }

    public function restored(Receipt $receipt): void
    {
        CalculateWarehouseBalanceFromDate::run($receipt->date->format('Y-m-d'));
    }

    public function forceDeleted(Receipt $receipt): void
    {
        CalculateWarehouseBalanceFromDate::run($receipt->date->format('Y-m-d'));
    }
}
