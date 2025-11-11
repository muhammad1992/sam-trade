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
        // Implementation keyin qilinadi
    }

    /**
     * Barcha customer accounting ma'lumotlarini tozalash
     *
     * @param int $customerId
     * @return void
     */
    protected function clearAllCustomerAccounting(int $customerId): void
    {
        // Implementation keyin qilinadi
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
        // debt_ledgers.is_opening_balance=true bo'lgan yozuvlarni olish
        // Implementation keyin qilinadi
        return collect();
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
        // Implementation keyin qilinadi
        return collect();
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
        // Implementation keyin qilinadi
        return collect();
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
        // Implementation keyin qilinadi
        return collect();
    }

    /**
     * Mijozning eng birinchi operatsiya sanasini topish
     *
     * @param int $customerId
     * @return Carbon|null
     */
    protected function getFirstOperationDate(int $customerId): ?Carbon
    {
        // Implementation keyin qilinadi
        return null;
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
        // Bu yerda asosiy logic:
        // 1. Barcha operatsiyalarni sana bo'yicha saralash
        // 2. Har bir operatsiya uchun:
        //    - Opening balance bo'lsa -> debt ledger'ga boshlang'ich qarz/predoplata yozish
        //    - Order bo'lsa -> debt ledger'ga debit yozish
        //    - Payment bo'lsa:
        //      a) Agar payment.currency_id != order.currency_id va qarz mavjud bo'lsa:
        //         - Payment'ni order.currency_id'ga convert qilish
        //         - Debt ledger'ga conversion haqida ma'lumot bilan credit yozish
        //         - Allocation qilish (shu order uchun)
        //      b) Agar payment.currency_id == order.currency_id bo'lsa:
        //         - FIFO tartibida eng eski qarzlardan boshlab yopish
        //         - Debt ledger'ga credit yozish
        //         - Allocation qilish (FIFO)
        //    - Change bo'lsa -> debt ledger'ga debit yozish (qaytim)
        // 3. Running balance'larni yangilash

        // Implementation keyin qilinadi
    }
}