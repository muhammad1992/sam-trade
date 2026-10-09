<?php

use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\Currency;
use Modules\Inventory\Models\Warehouse;
use Modules\Trade\Database\Factories\GoodFactory;
use Modules\Trade\Enums\OrderStatusesEnum;
use Modules\Trade\Models\Customer;
use Modules\Trade\Models\DebtLedger;
use Modules\Trade\Models\Order;
use Modules\Trade\Models\OrderChange;
use Modules\Trade\Models\OrderItem;
use Modules\Trade\Models\OrderPayment;
use Modules\Trade\Observers\OrderObserver;
use Modules\Trade\Services\DebtLedgerService;

/**
 * Valyutalar, sklad, tovar va kassani yaratib, joriy testga biriktiradi.
 */
function prepayFixtures(): void
{
    foreach ([Currency::UZS_ID => 'UZS', Currency::USD_ID => 'USD'] as $id => $code) {
        $currency = new Currency(['name' => $code, 'code' => $code]);
        $currency->id = $id;
        $currency->save();
    }

    test()->warehouse = Warehouse::factory()->create();
    test()->good = GoodFactory::new()->create();
    test()->cashbox = Cashbox::factory()->create();
}

function prepayCustomer(string $name = 'Mijoz'): Customer
{
    return Customer::query()->create(['name' => $name, 'status' => true]);
}

/**
 * Sotuv va bitta qatorini hodisalarsiz yaratib, OrderObserver::created ishini bajaradi.
 * order_items.price 99 999 999,99 dan oshmaydi, kattaroq summa uchun $units bering.
 */
function prepaySale(Customer $customer, float $total, string $date, int $currencyId = Currency::UZS_ID, int $units = 1): Order
{
    $order = Order::withoutEvents(fn (): Order => Order::query()->create([
        'customer_id' => $customer->id,
        'warehouse_id' => test()->warehouse->id,
        'currency_id' => $currencyId,
        'status' => OrderStatusesEnum::COMPLETED,
        'date' => $date,
    ]));

    OrderItem::withoutEvents(fn (): OrderItem => OrderItem::query()->create([
        'order_id' => $order->id,
        'item_id' => test()->good->id,
        'warehouse_id' => $order->warehouse_id,
        'amount' => $units,
        'price' => $total / $units,
    ]));

    app(OrderObserver::class)->created($order);

    return $order->refresh();
}

function prepayPayment(Customer $customer, float $amount, string $date, ?Order $order = null, int $currencyId = Currency::UZS_ID, ?float $exchangeRate = null): OrderPayment
{
    return OrderPayment::query()->create([
        'customer_id' => $order ? null : $customer->id,
        'order_id' => $order?->id,
        'currency_id' => $currencyId,
        'amount' => $amount,
        'exchange_rate' => $exchangeRate,
        'date' => $date,
        'cashbox_id' => test()->cashbox->id,
    ]);
}

function prepayChange(Order $order, float $amount, string $date, ?int $currencyId = null, ?float $exchangeRate = null): OrderChange
{
    return $order->changes()->create([
        'date' => $date,
        'amount' => $amount,
        'amount_uzs' => $amount,
        'currency_id' => $currencyId ?? $order->currency_id,
        'exchange_rate' => $exchangeRate,
        'cashbox_id' => test()->cashbox->id,
    ]);
}

function prepayBalance(Customer $customer, int $currencyId = Currency::UZS_ID): float
{
    return (float) app(DebtLedgerService::class)->getLatestBalanceByCurrency($customer->id, $currencyId);
}

/**
 * @return array{paid: float, remaining: float, status: string}
 */
function prepayState(Order $order): array
{
    $order->refresh();

    return [
        'paid' => (float) $order->paid_amount,
        'remaining' => (float) $order->remaining_amount,
        'status' => $order->payment_status,
    ];
}

/**
 * Ochiq sotuvlar qoldig'i = max(balans − boshlang'ich qarz, 0).
 */
function expectSalesMatchBalance(Customer $customer): void
{
    foreach ([Currency::UZS_ID, Currency::USD_ID] as $currencyId) {
        $openingDebt = (float) DebtLedger::query()
            ->where('customer_id', $customer->id)
            ->where('currency_id', $currencyId)
            ->where('is_opening_balance', true)
            ->where('type', 'debit')
            ->sum('amount');

        $openRemaining = (float) Order::query()
            ->where('customer_id', $customer->id)
            ->where('currency_id', $currencyId)
            ->where('remaining_amount', '>', 0)
            ->sum('remaining_amount');

        expect($openRemaining)->toEqualWithDelta(max(prepayBalance($customer, $currencyId) - $openingDebt, 0), 0.01);
    }
}
