<?php

namespace Modules\Trade\Services;

use Carbon\Carbon;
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
    ) {
    }

    /**
     * Order yaratilganda
     *
     * @param Order $order
     * @return void
     */
    public function handleOrderCreated(Order $order): void
    {
        // Agar customer_id null bo'lsa, hech narsa qilmaymiz
        if (!$order->customer_id) {
            return;
        }

        // Mijoz tarixini order sanasidan qayta hisoblash
        $this->recalculateCustomerAccountingFromDate($order->customer_id, $order->date);
    }

    /**
     * Order yangilanganda
     *
     * @param Order $order
     * @return void
     */
    public function handleOrderUpdated(Order $order): void
    {
        // Customer o'zgargan bo'lsa
        $customerChanged = $order->isDirty('customer_id');
        $oldCustomerId = $order->getOriginal('customer_id');

        // Eski customer uchun qayta hisoblash
        if ($customerChanged && $oldCustomerId) {
            $this->recalculateCustomerAccountingFromDate($oldCustomerId, $order->date);
        }

        // Yangi customer uchun qayta hisoblash
        if ($order->customer_id) {
            $this->recalculateCustomerAccountingFromDate($order->customer_id, $order->date);
        }
    }

    /**
     * Order o'chirilganda
     *
     * @param Order $order
     * @return void
     */
    public function handleOrderDeleted(Order $order): void
    {
        if (!$order->customer_id) {
            return;
        }

        // Mijoz tarixini order sanasidan qayta hisoblash
        $this->recalculateCustomerAccountingFromDate($order->customer_id, $order->date);
    }

    /**
     * OrderItem yaratilganda/yangilanganda/o'chirilganda
     *
     * @param OrderItem $orderItem
     * @return void
     */
    public function handleOrderItemChanged(OrderItem $orderItem): void
    {
        $orderItem->load('order');

        if (!$orderItem->order || !$orderItem->order->customer_id) {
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
     *
     * @param OrderPayment $payment
     * @return void
     */
    public function handlePaymentCreated(OrderPayment $payment): void
    {
        $customerId = $this->paymentService->getCustomerId($payment);

        if (!$customerId) {
            return;
        }

        // Mijoz tarixini payment sanasidan qayta hisoblash
        $this->recalculateCustomerAccountingFromDate($customerId, $payment->date);
    }

    /**
     * Payment yangilanganda
     *
     * @param OrderPayment $payment
     * @return void
     */
    public function handlePaymentUpdated(OrderPayment $payment): void
    {
        $customerId = $this->paymentService->getCustomerId($payment);

        // Eski sana ham hisobga olinadi
        $oldDate = $payment->getOriginal('date');
        $recalculateDate = $oldDate && $oldDate < $payment->date ? $oldDate : $payment->date;

        if (!$customerId) {
            return;
        }

        // Mijoz tarixini eng eski sanadan qayta hisoblash
        $this->recalculateCustomerAccountingFromDate($customerId, $recalculateDate);
    }

    /**
     * Payment o'chirilganda
     *
     * @param OrderPayment $payment
     * @return void
     */
    public function handlePaymentDeleted(OrderPayment $payment): void
    {
        $customerId = $this->paymentService->getCustomerId($payment);

        if (!$customerId) {
            return;
        }

        // Mijoz tarixini payment sanasidan qayta hisoblash
        $this->recalculateCustomerAccountingFromDate($customerId, $payment->date);
    }

    /**
     * OrderChange (qaytim) yaratilganda
     *
     * @param OrderChange $orderChange
     * @return void
     */
    public function handleOrderChangeCreated(OrderChange $orderChange): void
    {
        $orderChange->load('order');

        if (!$orderChange->order || !$orderChange->order->customer_id) {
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
     *
     * @param OrderChange $orderChange
     * @return void
     */
    public function handleOrderChangeUpdated(OrderChange $orderChange): void
    {
        $orderChange->load('order');

        if (!$orderChange->order || !$orderChange->order->customer_id) {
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
     *
     * @param OrderChange $orderChange
     * @return void
     */
    public function handleOrderChangeDeleted(OrderChange $orderChange): void
    {
        $orderChange->load('order');

        if (!$orderChange->order || !$orderChange->order->customer_id) {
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
     * @param int $customerId
     * @param Carbon|string|null $fromDate - null bo'lsa eng boshidan qayta hisoblaydi
     * @return void
     */
    public function recalculateCustomerAccountingFromDate(int $customerId, $fromDate = null): void
    {
        DB::transaction(function () use ($customerId, $fromDate) {
            // Agar fromDate null bo'lsa, barcha ma'lumotlarni tozalash
            if ($fromDate === null) {
                // 1. Barcha eski debt ledger va allocation'larni tozalash
                $this->clearAllCustomerAccounting($customerId);
            } else {
                // 1. Ma'lum sanadan boshlab eski debt ledger va allocation'larni tozalash
                $this->clearAccountingFromDate($customerId, $fromDate);
            }

            // 2. Opening balance'larni olish (agar mavjud bo'lsa)
            $openingBalances = $this->getCustomerOpeningBalances($customerId, $fromDate);

            // 3. Orderlarni sanasi bo'yicha olish
            $orders = $this->getCustomerOrdersFromDate($customerId, $fromDate);

            // 4. Paymentlarni sanasi bo'yicha olish
            $payments = $this->getCustomerPaymentsFromDate($customerId, $fromDate);

            // 5. Order change'larni sanasi bo'yicha olish
            $changes = $this->getCustomerChangesFromDate($customerId, $fromDate);

            // 6. Barcha operatsiyalarni sana bo'yicha saralash va qayta ishlash
            $this->processAccountingOperations($customerId, $openingBalances, $orders, $payments, $changes);
        });
    }

    /**
     * Mijozning barcha accounting'ini to'liq qayta hisoblash
     *
     * @param int $customerId
     * @return void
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
     * Ma'lum sanadan boshlab accounting ma'lumotlarini tozalash
     *
     * @param int $customerId
     * @param Carbon|string $fromDate
     * @return void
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

        // Payment allocations'ni o'chirish
        DB::table('payment_allocations')
            ->where('customer_id', $customerId)
            ->where('allocation_date', '>=', $dateString)
            ->delete();
    }

    /**
     * Barcha customer accounting ma'lumotlarini tozalash
     *
     * @param int $customerId
     * @return void
     */
    protected function clearAllCustomerAccounting(int $customerId): void
    {
        // Barcha debt ledger entries'ni o'chirish (opening balance'lardan tashqari)
        DB::table('debt_ledgers')
            ->where('customer_id', $customerId)
            ->where('is_opening_balance', false)
            ->delete();

        // Barcha payment allocations'ni o'chirish
        DB::table('payment_allocations')
            ->where('customer_id', $customerId)
            ->delete();
    }

    /**
     * Mijozning opening balance'larini olish
     *
     * @param int $customerId
     * @param Carbon|string|null $fromDate
     * @return \Illuminate\Support\Collection
     */
    protected function getCustomerOpeningBalances(int $customerId, $fromDate = null): \Illuminate\Support\Collection
    {
        $query = DB::table('debt_ledgers')
            ->where('customer_id', $customerId)
            ->where('is_opening_balance', true);

        if ($fromDate !== null) {
            $dateString = $fromDate instanceof Carbon ? $fromDate->toDateString() : $fromDate;
            $query->where('date', '>=', $dateString);
        }

        return $query->orderBy('date')
            ->orderBy('id')
            ->get()
            ->map(function ($entry) {
                $entry->operation_type = 'opening_balance';
                return $entry;
            });
    }

    /**
     * Mijozning ma'lum sanadan keyingi orderlarini olish
     *
     * @param int $customerId
     * @param Carbon|string|null $fromDate
     * @return \Illuminate\Support\Collection
     */
    protected function getCustomerOrdersFromDate(int $customerId, $fromDate = null): \Illuminate\Support\Collection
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
     * @param int $customerId
     * @param Carbon|string|null $fromDate
     * @return \Illuminate\Support\Collection
     */
    protected function getCustomerPaymentsFromDate(int $customerId, $fromDate = null): \Illuminate\Support\Collection
    {
        $query = DB::table('order_payments')
            ->leftJoin('orders', 'order_payments.order_id', '=', 'orders.id')
            ->where(function ($q) use ($customerId) {
                $q->where('order_payments.customer_id', $customerId)
                  ->orWhere('orders.customer_id', $customerId);
            })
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
     * @param int $customerId
     * @param Carbon|string|null $fromDate
     * @return \Illuminate\Support\Collection
     */
    protected function getCustomerChangesFromDate(int $customerId, $fromDate = null): \Illuminate\Support\Collection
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
     *
     * @param int $customerId
     * @return Carbon|null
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
            ->where(function ($q) use ($customerId) {
                $q->where('order_payments.customer_id', $customerId)
                  ->orWhere('orders.customer_id', $customerId);
            })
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

        return !empty($dates) ? Carbon::parse(min($dates)) : null;
    }

    /**
     * Barcha accounting operatsiyalarini qayta ishlash
     * ASOSIY BUSINESS LOGIC
     *
     * @param int $customerId
     * @param \Illuminate\Support\Collection $openingBalances
     * @param \Illuminate\Support\Collection $orders
     * @param \Illuminate\Support\Collection $payments
     * @param \Illuminate\Support\Collection $changes
     * @return void
     */
    protected function processAccountingOperations(
        int $customerId,
        \Illuminate\Support\Collection $openingBalances,
        \Illuminate\Support\Collection $orders,
        \Illuminate\Support\Collection $payments,
        \Illuminate\Support\Collection $changes
    ): void {
        // 1. Barcha operatsiyalarni birlashtirib, sana bo'yicha saralash
        $allOperations = collect()
            ->merge($openingBalances)
            ->merge($orders)
            ->merge($payments)
            ->merge($changes)
            ->sortBy([
                ['date', 'asc'],
                ['id', 'asc']
            ]);

        // Running credit balance tracking (for automatic allocation)
        $creditBalances = [];  // currency_id => amount

        // 2. Har bir operatsiya uchun tegishli service'ni chaqirish
        foreach ($allOperations as $operation) {
            switch ($operation->operation_type) {
                case 'opening_balance':
                    // Track opening balance credit for automatic allocation
                    if ($operation->type === 'credit') {
                        $currencyId = $operation->currency_id;
                        if (!isset($creditBalances[$currencyId])) {
                            $creditBalances[$currencyId] = 0;
                        }
                        $creditBalances[$currencyId] += $operation->amount;
                    }
                    break;

                case 'order':
                    // Debt ledger'ga order uchun debit yozish
                    $this->debtLedgerService->handleOrderCreated($operation);

                    // AUTO CREDIT ALLOCATION DISABLED
                    // Reason: Overpayments should not be automatically allocated to other orders
                    // This prevents issues like payment #178's overpayment being allocated to order #205
                    // Credits should only be allocated manually or through explicit business rules

                    // ORIGINAL CODE COMMENTED OUT:
                    // // Check if we have credit balance to allocate
                    // $currencyId = $operation->currency_id;
                    // // Net order amount = total_amount - discount
                    // $orderAmount = ($operation->total_amount ?? $operation->calculated_total ?? 0) - ($operation->discount ?? 0);

                    // if (isset($creditBalances[$currencyId]) && $creditBalances[$currencyId] > 0 && $orderAmount > 0) {
                    //     // Allocate existing credit to this order
                    //     $amountToAllocate = min($creditBalances[$currencyId], $orderAmount);

                    //     // Create virtual payment for allocation
                    //     $virtualPayment = (object)[
                    //         'id' => null,  // No actual payment
                    //         'customer_id' => $customerId,
                    //         'resolved_customer_id' => $customerId,
                    //         'order_id' => $operation->id,
                    //         'amount' => $amountToAllocate,
                    //         'currency_id' => $currencyId,
                    //         'date' => $operation->date,
                    //         'is_credit_allocation' => true  // Flag for credit allocation
                    //     ];

                    //     // Allocate credit to order
                    //     $this->paymentAllocationService->allocateCreditToOrder(
                    //         $customerId,
                    //         $operation->id,
                    //         $amountToAllocate,
                    //         $currencyId,
                    //         $operation->date
                    //     );

                    //     // Reduce credit balance
                    //     $creditBalances[$currencyId] -= $amountToAllocate;
                    // }
                    break;

                case 'payment':
                    // Payment'ni qayta ishlash va allocation qilish
                    $this->debtLedgerService->handlePaymentCreated($operation);

                    // Allocate payment and get any overpayment
                    $overpayment = $this->paymentAllocationService->allocatePayment($operation);

                    // Track overpayment as credit for future orders
                    if ($overpayment > 0) {
                        $currencyId = $operation->currency_id;
                        if (!isset($creditBalances[$currencyId])) {
                            $creditBalances[$currencyId] = 0;
                        }
                        $creditBalances[$currencyId] += $overpayment;
                    }
                    break;

                case 'change':
                    // Order change (qaytim) uchun debit yozish
                    $this->debtLedgerService->handleOrderChangeCreated($operation);
                    $this->paymentAllocationService->allocateOrderChange($operation);
                    break;
            }
        }

        // 3. Running balance'larni qayta hisoblash
        $this->debtLedgerService->recalculateRunningBalances($customerId);
    }
}
