<?php

namespace Modules\Inventory\Observers;

use Modules\Inventory\Actions\CalculateWarehouseBalanceFromDate;
use Modules\Inventory\Models\Sale;
use Modules\Inventory\Models\SalePayment;

class SaleObserver
{
    public function created(Sale $sale): void
    {
        CalculateWarehouseBalanceFromDate::run($sale->date->format('Y-m-d'));
    }

    public function updated(Sale $sale): void
    {
        CalculateWarehouseBalanceFromDate::run($sale->date->format('Y-m-d'));
    }

    /**
     * Handle the Sale "deleting" event.
     */
    public function deleting(Sale $sale): void
    {
        if ($sale->payments()->exists()) {
            $sale->payments()->each(function (SalePayment $payment) {
                $payment->delete();
            });
        }
    }

    public function deleted(Sale $sale): void
    {
        CalculateWarehouseBalanceFromDate::run($sale->date->format('Y-m-d'));
    }

    /**
     * Handle the Sale "restoring" event.
     */
    public function restoring(Sale $sale): void
    {
        if ($sale->payments()->exists()) {
            $sale->payments()->each(function (SalePayment $salePayment) use ($sale) {
                if ($sale->deleted_at === $salePayment->deleted_at) {
                    $salePayment->restore();
                }
            });
        }
    }

    public function restored(Sale $sale): void
    {
        CalculateWarehouseBalanceFromDate::run($sale->date->format('Y-m-d'));
    }

    /**
     * Handle the Sale "forceDeleting" event.
     */
    public function forceDeleting(Sale $sale): void
    {
        if ($sale->payments()->withTrashed()->exists()) {
            $sale->payments()->withTrashed()->each(function (SalePayment $payment) {
                $payment->forceDelete();
            });
        }
    }

    public function forceDeleted(Sale $sale): void
    {
        CalculateWarehouseBalanceFromDate::run($sale->date->format('Y-m-d'));
    }
}
