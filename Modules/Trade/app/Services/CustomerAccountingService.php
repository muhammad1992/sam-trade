<?php

namespace Modules\Trade\Services;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Trade\Models\Customer;
use Modules\Trade\Models\Order;
use Modules\Trade\Models\OrderChange;
use Modules\Trade\Models\OrderItem;
use Modules\Trade\Models\OrderPayment;

class CustomerAccountingService
{
    public function __construct(
        protected DebtLedgerService $debtLedgerService,
        protected PaymentAllocationService $paymentAllocationService,
        protected OrderService $orderService,
        protected PaymentService $paymentService
    ) {}

    /**
     * Order yaratilganda
     */
    public function handleOrderCreated(Order $order): void
    {
        // Agar customer_id null bo'lsa, hech narsa qilmaymiz
        if (! $order->customer_id) {
            return;
        }

        // Mijoz tarixini order sanasidan qayta hisoblash
        $this->recalculateCustomerAccountingFromDate($order->customer_id, $order->date);
    }

    /**
     * Order yangilanganda
     *
     * Eski mijoz va eski sana chaqiruvchidan olinadi: observer avval updateCachedFields
     * (saveQuietly) ni chaqiradi, shundan keyin modelning original qiymatlari yo'qoladi.
     *
     * @param  Carbon|string|null  $previousDate
     */
    public function handleOrderUpdated(Order $order, ?int $previousCustomerId, $previousDate): void
    {
        $recalculateDate = $previousDate && $previousDate < $order->date ? $previousDate : $order->date;

        // Eski customer uchun qayta hisoblash
        if ($previousCustomerId && $previousCustomerId !== (int) $order->customer_id) {
            $this->recalculateCustomerAccountingFromDate($previousCustomerId, $recalculateDate);
        }

        // Yangi customer uchun qayta hisoblash
        if ($order->customer_id) {
            $this->recalculateCustomerAccountingFromDate($order->customer_id, $recalculateDate);
        }
    }

    /**
     * Order o'chirilganda
     */
    public function handleOrderDeleted(Order $order): void
    {
        if (! $order->customer_id) {
            return;
        }

        // Mijoz tarixini order sanasidan qayta hisoblash
        $this->recalculateCustomerAccountingFromDate($order->customer_id, $order->date);
    }

    /**
     * OrderItem yaratilganda/yangilanganda/o'chirilganda
     */
    public function handleOrderItemChanged(OrderItem $orderItem): void
    {
        $orderItem->load('order');

        if (! $orderItem->order || ! $orderItem->order->customer_id) {
            return;
        }

        // Mijoz tarixini order sanasidan qayta hisoblash
        $this->recalculateCustomerAccountingFromDate(
            $orderItem->order->customer_id,
            $orderItem->order->date
        );
    }

    /**
     * Payment yaratilganda
     */
    public function handlePaymentCreated(OrderPayment $payment): void
    {
        $customerId = $this->paymentService->getCustomerId($payment);

        if (! $customerId) {
            return;
        }

        // Mijoz tarixini payment sanasidan qayta hisoblash
        $this->recalculateCustomerAccountingFromDate($customerId, $payment->date);
    }

    /**
     * Payment yangilanganda
     */
    public function handlePaymentUpdated(OrderPayment $payment): void
    {
        $customerId = $this->paymentService->getCustomerId($payment);

        // Eski sana ham hisobga olinadi
        $oldDate = $payment->getOriginal('date');
        $recalculateDate = $oldDate && $oldDate < $payment->date ? $oldDate : $payment->date;

        // To'lov boshqa mijozga yoki boshqa mijozning sotuviga ko'chirilgan bo'lsa, eski mijoz ham qayta hisoblanadi
        $oldCustomerId = $payment->getOriginal('customer_id')
            ?? Order::withTrashed()->whereKey($payment->getOriginal('order_id'))->value('customer_id');

        if ($oldCustomerId && (int) $oldCustomerId !== (int) $customerId) {
            $this->recalculateCustomerAccountingFromDate($oldCustomerId, $recalculateDate);
        }

        if (! $customerId) {
            return;
        }

        // Mijoz tarixini eng eski sanadan qayta hisoblash
        $this->recalculateCustomerAccountingFromDate($customerId, $recalculateDate);
    }

    /**
     * Payment o'chirilganda
     */
    public function handlePaymentDeleted(OrderPayment $payment): void
    {
        $customerId = $this->paymentService->getCustomerId($payment);

        if (! $customerId) {
            return;
        }

        // Mijoz tarixini payment sanasidan qayta hisoblash
        $this->recalculateCustomerAccountingFromDate($customerId, $payment->date);
    }

    /**
     * OrderChange (qaytim) yaratilganda
     */
    public function handleOrderChangeCreated(OrderChange $orderChange): void
    {
        $orderChange->load('order');

        if (! $orderChange->order || ! $orderChange->order->customer_id) {
            return;
        }

        // Mijoz tarixini change sanasidan qayta hisoblash
        $this->recalculateCustomerAccountingFromDate(
            $orderChange->order->customer_id,
            $orderChange->date
        );
    }

    /**
     * OrderChange yangilanganda
     */
    public function handleOrderChangeUpdated(OrderChange $orderChange): void
    {
        $orderChange->load('order');

        if (! $orderChange->order || ! $orderChange->order->customer_id) {
            return;
        }

        // Eski sana ham hisobga olinadi
        $oldDate = $orderChange->getOriginal('date');
        $recalculateDate = $oldDate && $oldDate < $orderChange->date ? $oldDate : $orderChange->date;

        // Mijoz tarixini eng eski sanadan qayta hisoblash
        $this->recalculateCustomerAccountingFromDate(
            $orderChange->order->customer_id,
            $recalculateDate
        );
    }

    /**
     * OrderChange o'chirilganda
     */
    public function handleOrderChangeDeleted(OrderChange $orderChange): void
    {
        $orderChange->load('order');

        if (! $orderChange->order || ! $orderChange->order->customer_id) {
            return;
        }

        // Mijoz tarixini change sanasidan qayta hisoblash
        $this->recalculateCustomerAccountingFromDate(
            $orderChange->order->customer_id,
            $orderChange->date
        );
    }

    /**
     * Mijoz accounting'ini ma'lum sanadan boshlab qayta hisoblash
     * Bu yerda asosiy business logic
     *
     * @param  Carbon|string|null  $fromDate  - null bo'lsa eng boshidan qayta hisoblaydi
     */
    public function recalculateCustomerAccountingFromDate(int $customerId, $fromDate = null): void
    {
        DB::transaction(function () use ($customerId, $fromDate) {
            // Agar fromDate null bo'lsa, barcha ma'lumotlarni tozalash
            if ($fromDate === null) {
                // 1. Barcha eski debt ledger yozuvlarini tozalash
                $this->clearAllCustomerAccounting($customerId);
            } else {
                // 1. Ma'lum sanadan boshlab eski debt ledger yozuvlarini tozalash
                $this->clearAccountingFromDate($customerId, $fromDate);
            }

            // 2. Orderlarni sanasi bo'yicha olish
            $orders = $this->getCustomerOrdersFromDate($customerId, $fromDate);

            // 3. Paymentlarni sanasi bo'yicha olish
            $payments = $this->getCustomerPaymentsFromDate($customerId, $fromDate);

            // 4. Order change'larni sanasi bo'yicha olish
            $changes = $this->getCustomerChangesFromDate($customerId, $fromDate);

            // 5. Barcha operatsiyalarni sana bo'yicha saralash va qayta ishlash
            $this->processAccountingOperations($customerId, $orders, $payments, $changes);
        });
    }

    /**
     * Mijozning barcha accounting'ini to'liq qayta hisoblash
     */
    public function rebuildCustomerAccounting(int $customerId): void
    {
        DB::transaction(function () use ($customerId) {
            // 1. Barcha eski ma'lumotlarni tozalash
            $this->clearAllCustomerAccounting($customerId);

            // 2. Eng eski operatsiya sanasini topish
            $firstDate = $this->getFirstOperationDate($customerId);

            if ($firstDate) {
                // 3. Shu sanadan boshlab qayta hisoblash
                $this->recalculateCustomerAccountingFromDate($customerId, $firstDate);
            }
        });
    }

    /**
     * Ma'lum sanadan boshlab qarz daftari yozuvlarini tozalash
     *
     * Taqsimot bu yerda tozalanmaydi: uni PaymentAllocationService har safar to'liq qayta quradi.
     *
     * @param  Carbon|string  $fromDate
     */
    protected function clearAccountingFromDate(int $customerId, $fromDate): void
    {
        $dateString = $fromDate instanceof Carbon ? $fromDate->toDateString() : $fromDate;

        // Debt ledger entries'ni o'chirish (opening balance'lardan tashqari)
        DB::table('debt_ledgers')
            ->where('customer_id', $customerId)
            ->where('date', '>=', $dateString)
            ->where('is_opening_balance', false)
            ->delete();
    }

    /**
     * Mijozning barcha qarz daftari yozuvlarini tozalash
     */
    protected function clearAllCustomerAccounting(int $customerId): void
    {
        // Barcha debt ledger entries'ni o'chirish (opening balance'lardan tashqari)
        DB::table('debt_ledgers')
            ->where('customer_id', $customerId)
            ->where('is_opening_balance', false)
            ->delete();
    }

    /**
     * Mijozning ma'lum sanadan keyingi orderlarini olish
     *
     * @param  Carbon|string|null  $fromDate
     */
    protected function getCustomerOrdersFromDate(int $customerId, $fromDate = null): Collection
    {
        $query = DB::table('orders')
            ->where('customer_id', $customerId)
            ->whereNull('deleted_at');

        if ($fromDate !== null) {
            $dateString = $fromDate instanceof Carbon ? $fromDate->toDateString() : $fromDate;
            $query->where('date', '>=', $dateString);
        }

        return $query->orderBy('date')
            ->orderBy('id')
            ->get()
            ->map(function ($order) {
                $order->operation_type = 'order';
                // Order items'larni olish va total_amount hisoblash
                $order->items = DB::table('order_items')
                    ->where('order_id', $order->id)
                    ->whereNull('deleted_at')
                    ->get();

                $order->calculated_total = $order->items->sum(function ($item) {
                    return $item->amount * $item->price;
                });

                return $order;
            });
    }

    /**
     * Mijozning ma'lum sanadan keyingi paymentlarini olish
     *
     * @param  Carbon|string|null  $fromDate
     */
    protected function getCustomerPaymentsFromDate(int $customerId, $fromDate = null): Collection
    {
        // To'lov bitta mijozga tegishli: avval o'zining customer_id'si, bo'lmasa sotuvniki (PaymentService::getCustomerId kabi)
        $query = DB::table('order_payments')
            ->leftJoin('orders', 'order_payments.order_id', '=', 'orders.id')
            ->whereRaw('COALESCE(order_payments.customer_id, orders.customer_id) = ?', [$customerId])
            ->whereNull('order_payments.deleted_at')
            ->select('order_payments.*', 'orders.customer_id as order_customer_id');

        if ($fromDate !== null) {
            $dateString = $fromDate instanceof Carbon ? $fromDate->toDateString() : $fromDate;
            $query->where('order_payments.date', '>=', $dateString);
        }

        return $query->orderBy('order_payments.date')
            ->orderBy('order_payments.id')
            ->get()
            ->map(function ($payment) {
                $payment->operation_type = 'payment';
                // Customer ID ni aniqlash (payment'dan yoki order'dan)
                $payment->resolved_customer_id = $payment->customer_id ?? $payment->order_customer_id;

                return $payment;
            });
    }

    /**
     * Mijozning ma'lum sanadan keyingi change'larini olish
     *
     * @param  Carbon|string|null  $fromDate
     */
    protected function getCustomerChangesFromDate(int $customerId, $fromDate = null): Collection
    {
        $query = DB::table('order_changes')
            ->join('orders', 'order_changes.order_id', '=', 'orders.id')
            ->where('orders.customer_id', $customerId)
            ->whereNull('order_changes.deleted_at')
            ->select('order_changes.*', 'orders.customer_id', 'orders.currency_id as order_currency_id');

        if ($fromDate !== null) {
            $dateString = $fromDate instanceof Carbon ? $fromDate->toDateString() : $fromDate;
            $query->where('order_changes.date', '>=', $dateString);
        }

        return $query->orderBy('order_changes.date')
            ->orderBy('order_changes.id')
            ->get()
            ->map(function ($change) {
                $change->operation_type = 'change';

                return $change;
            });
    }

    /**
     * Mijozning eng birinchi operatsiya sanasini topish
     */
    protected function getFirstOperationDate(int $customerId): ?Carbon
    {
        $dates = [];

        // Opening balance sanasi
        $openingDate = DB::table('debt_ledgers')
            ->where('customer_id', $customerId)
            ->where('is_opening_balance', true)
            ->min('date');
        if ($openingDate) {
            $dates[] = $openingDate;
        }

        // Eng birinchi order sanasi
        $firstOrderDate = DB::table('orders')
            ->where('customer_id', $customerId)
            ->whereNull('deleted_at')
            ->min('date');
        if ($firstOrderDate) {
            $dates[] = $firstOrderDate;
        }

        // Eng birinchi payment sanasi
        $firstPaymentDate = DB::table('order_payments')
            ->leftJoin('orders', 'order_payments.order_id', '=', 'orders.id')
            ->whereRaw('COALESCE(order_payments.customer_id, orders.customer_id) = ?', [$customerId])
            ->whereNull('order_payments.deleted_at')
            ->min('order_payments.date');
        if ($firstPaymentDate) {
            $dates[] = $firstPaymentDate;
        }

        // Eng birinchi change sanasi
        $firstChangeDate = DB::table('order_changes')
            ->join('orders', 'order_changes.order_id', '=', 'orders.id')
            ->where('orders.customer_id', $customerId)
            ->whereNull('order_changes.deleted_at')
            ->min('order_changes.date');
        if ($firstChangeDate) {
            $dates[] = $firstChangeDate;
        }

        return ! empty($dates) ? Carbon::parse(min($dates)) : null;
    }

    /**
     * Operatsiyalarni qarz daftariga yozadi, keyin mijozning taqsimotini qayta quradi
     */
    protected function processAccountingOperations(
        int $customerId,
        Collection $orders,
        Collection $payments,
        Collection $changes
    ): void {
        // 1. Barcha operatsiyalarni birlashtirib, sana bo'yicha saralash
        $allOperations = collect()
            ->merge($orders)
            ->merge($payments)
            ->merge($changes)
            ->sortBy([
                ['date', 'asc'],
                ['id', 'asc'],
            ]);

        // 2. Har bir operatsiyani qarz daftariga yozish
        foreach ($allOperations as $operation) {
            match ($operation->operation_type) {
                'order' => $this->debtLedgerService->handleOrderCreated($operation),
                'payment' => $this->debtLedgerService->handlePaymentCreated($operation),
                'change' => $this->debtLedgerService->handleOrderChangeCreated($operation),
            };
        }

        // 3. Running balance'larni qayta hisoblash
        $this->debtLedgerService->recalculateRunningBalances($customerId);

        // 4. Taqsimot va sotuvlarning to'lov holati qarz daftaridan to'liq qayta quriladi
        $this->paymentAllocationService->rebuildForCustomer($customerId);
    }
}
