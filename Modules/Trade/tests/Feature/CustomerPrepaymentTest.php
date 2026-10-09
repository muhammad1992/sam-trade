<?php

use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\Currency;
use Modules\Cash\Models\CurrencyRate;
use Modules\Inventory\Models\Warehouse;
use Modules\Trade\Actions\RecalculateCustomerPayments;
use Modules\Trade\Database\Factories\GoodFactory;
use Modules\Trade\Enums\OrderStatusesEnum;
use Modules\Trade\Filament\Resources\OrderResource\Pages\ViewOrder;
use Modules\Trade\Models\Customer;
use Modules\Trade\Models\DebtLedger;
use Modules\Trade\Models\Order;
use Modules\Trade\Models\OrderChange;
use Modules\Trade\Models\OrderItem;
use Modules\Trade\Models\OrderPayment;
use Modules\Trade\Models\PaymentAllocation;
use Modules\Trade\Observers\OrderObserver;
use Modules\Trade\Services\DebtLedgerService;
use Modules\Trade\Services\OrderService;
use Spatie\Permission\Models\Permission;

function prepayCustomer(string $name = 'Mijoz'): Customer
{
    return Customer::query()->create(['name' => $name, 'status' => true]);
}

/**
 * Sotuv va bitta qatorini hodisalarsiz yaratib, OrderObserver::created ishini bajaradi.
 */
function prepaySale(Customer $customer, float $total, string $date, int $currencyId = Currency::UZS_ID): Order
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
        'amount' => 1,
        'price' => $total,
    ]));

    app(OrderObserver::class)->created($order);

    return $order->refresh();
}

function prepayPayment(Customer $customer, float $amount, string $date, ?Order $order = null, int $currencyId = Currency::UZS_ID): OrderPayment
{
    return OrderPayment::query()->create([
        'customer_id' => $order ? null : $customer->id,
        'order_id' => $order?->id,
        'currency_id' => $currencyId,
        'amount' => $amount,
        'date' => $date,
        'cashbox_id' => test()->cashbox->id,
    ]);
}

function prepayChange(Order $order, float $amount, string $date): OrderChange
{
    return $order->changes()->create([
        'date' => $date,
        'amount' => $amount,
        'amount_uzs' => $amount,
        'currency_id' => $order->currency_id,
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

beforeEach(function () {
    foreach ([Currency::UZS_ID => 'UZS', Currency::USD_ID => 'USD'] as $id => $code) {
        $currency = new Currency(['name' => $code, 'code' => $code]);
        $currency->id = $id;
        $currency->save();
    }

    $this->warehouse = Warehouse::factory()->create();
    $this->good = GoodFactory::new()->create();
    $this->cashbox = Cashbox::factory()->create();
    $this->customer = prepayCustomer();
});

it('closes a later sale from an earlier prepayment', function () {
    prepayPayment($this->customer, 10_000_000, '2026-10-01');
    $sale = prepaySale($this->customer, 6_000_000, '2026-10-05');

    expect(prepayState($sale))->toBe(['paid' => 6_000_000.0, 'remaining' => 0.0, 'status' => 'paid'])
        ->and(prepayBalance($this->customer))->toBe(-4_000_000.0);
    expectSalesMatchBalance($this->customer);
});

it('spends a prepayment on the oldest sales first and leaves the rest as debt', function () {
    prepayPayment($this->customer, 10_000_000, '2026-10-01');
    $first = prepaySale($this->customer, 6_000_000, '2026-10-05');
    $second = prepaySale($this->customer, 7_000_000, '2026-10-08');

    expect(prepayState($first))->toBe(['paid' => 6_000_000.0, 'remaining' => 0.0, 'status' => 'paid'])
        ->and(prepayState($second))->toBe(['paid' => 4_000_000.0, 'remaining' => 3_000_000.0, 'status' => 'partial'])
        ->and(prepayBalance($this->customer))->toBe(3_000_000.0);
    expectSalesMatchBalance($this->customer);
});

it('links each allocation to the payment that paid the sale', function () {
    $payment = prepayPayment($this->customer, 10_000_000, '2026-10-01');
    $sale = prepaySale($this->customer, 6_000_000, '2026-10-05');

    $allocations = PaymentAllocation::query()->where('customer_id', $this->customer->id)->get();

    expect($allocations)->toHaveCount(1)
        ->and($allocations[0]->payment_id)->toBe($payment->id)
        ->and($allocations[0]->order_id)->toBe($sale->id)
        ->and((float) $allocations[0]->amount)->toBe(6_000_000.0)
        ->and($allocations[0]->allocation_type)->toBe('payment')
        ->and($allocations[0]->allocation_date->toDateString())->toBe('2026-10-05');
});

it('gives the same result when the payment comes after the sales', function () {
    $first = prepaySale($this->customer, 6_000_000, '2026-10-05');
    $second = prepaySale($this->customer, 7_000_000, '2026-10-08');
    prepayPayment($this->customer, 10_000_000, '2026-10-10');

    expect(prepayState($first))->toBe(['paid' => 6_000_000.0, 'remaining' => 0.0, 'status' => 'paid'])
        ->and(prepayState($second))->toBe(['paid' => 4_000_000.0, 'remaining' => 3_000_000.0, 'status' => 'partial']);
    expectSalesMatchBalance($this->customer);
});

it('closes a same-day sale regardless of which was entered first', function (bool $paymentFirst) {
    if ($paymentFirst) {
        prepayPayment($this->customer, 5_000_000, '2026-10-05');
        $sale = prepaySale($this->customer, 5_000_000, '2026-10-05');
    } else {
        $sale = prepaySale($this->customer, 5_000_000, '2026-10-05');
        prepayPayment($this->customer, 5_000_000, '2026-10-05');
    }

    expect(prepayState($sale))->toBe(['paid' => 5_000_000.0, 'remaining' => 0.0, 'status' => 'paid'])
        ->and(prepayBalance($this->customer))->toBe(0.0);
})->with(['payment first' => true, 'sale first' => false]);

it('moves the excess of a sale-linked payment to older debt and then to later sales', function () {
    $old = prepaySale($this->customer, 100_000, '2026-10-01');
    $paid = prepaySale($this->customer, 50_000, '2026-10-03');
    prepayPayment($this->customer, 200_000, '2026-10-03', $paid);
    $later = prepaySale($this->customer, 80_000, '2026-10-07');

    expect(prepayState($paid))->toBe(['paid' => 50_000.0, 'remaining' => 0.0, 'status' => 'paid'])
        ->and(prepayState($old))->toBe(['paid' => 100_000.0, 'remaining' => 0.0, 'status' => 'paid'])
        ->and(prepayState($later))->toBe(['paid' => 50_000.0, 'remaining' => 30_000.0, 'status' => 'partial'])
        ->and(prepayBalance($this->customer))->toBe(30_000.0);
    expectSalesMatchBalance($this->customer);
});

it('keeps a sale-linked payment on its own sale before older debt', function () {
    $old = prepaySale($this->customer, 100_000, '2026-10-01');
    $paid = prepaySale($this->customer, 50_000, '2026-10-03');
    prepayPayment($this->customer, 50_000, '2026-10-03', $paid);

    expect(prepayState($paid)['status'])->toBe('paid')
        ->and(prepayState($old))->toBe(['paid' => 0.0, 'remaining' => 100_000.0, 'status' => 'unpaid']);
    expectSalesMatchBalance($this->customer);
});

it('treats a payment with change as exact payment of its sale', function () {
    $other = prepaySale($this->customer, 30_000, '2026-10-01');
    $sale = prepaySale($this->customer, 100_000, '2026-10-05');
    prepayPayment($this->customer, 120_000, '2026-10-05', $sale);
    prepayChange($sale, 20_000, '2026-10-05');

    expect(prepayState($sale))->toBe(['paid' => 100_000.0, 'remaining' => 0.0, 'status' => 'paid'])
        ->and(prepayState($other))->toBe(['paid' => 0.0, 'remaining' => 30_000.0, 'status' => 'unpaid'])
        ->and(prepayBalance($this->customer))->toBe(30_000.0);
    expectSalesMatchBalance($this->customer);
});

it('reopens a paid sale when change is given later without spare money', function () {
    prepayPayment($this->customer, 100_000, '2026-10-01');
    $sale = prepaySale($this->customer, 100_000, '2026-10-05');
    prepayChange($sale, 30_000, '2026-10-09');

    expect(prepayState($sale))->toBe(['paid' => 70_000.0, 'remaining' => 30_000.0, 'status' => 'partial'])
        ->and(prepayBalance($this->customer))->toBe(30_000.0);
    expectSalesMatchBalance($this->customer);
});

it('does not cross currencies', function () {
    prepayPayment($this->customer, 100, '2026-10-01', null, Currency::USD_ID);
    $sale = prepaySale($this->customer, 100_000, '2026-10-05');

    expect(prepayState($sale))->toBe(['paid' => 0.0, 'remaining' => 100_000.0, 'status' => 'unpaid'])
        ->and(prepayBalance($this->customer, Currency::USD_ID))->toBe(-100.0)
        ->and(prepayBalance($this->customer, Currency::UZS_ID))->toBe(100_000.0);
    expectSalesMatchBalance($this->customer);
});

it('converts a sale-linked payment in another currency into the sale currency', function () {
    CurrencyRate::query()->create(['currency_id' => Currency::USD_ID, 'date' => '2026-01-01', 'rate' => 12_500]);

    $sale = prepaySale($this->customer, 100, '2026-10-05', Currency::USD_ID);
    $later = prepaySale($this->customer, 40, '2026-10-08', Currency::USD_ID);
    prepayPayment($this->customer, 1_500_000, '2026-10-05', $sale, Currency::UZS_ID);

    expect(prepayState($sale))->toBe(['paid' => 100.0, 'remaining' => 0.0, 'status' => 'paid'])
        ->and(prepayState($later))->toBe(['paid' => 20.0, 'remaining' => 20.0, 'status' => 'partial'])
        ->and(prepayBalance($this->customer, Currency::USD_ID))->toBe(20.0)
        ->and(prepayBalance($this->customer, Currency::UZS_ID))->toBe(0.0);
    expectSalesMatchBalance($this->customer);
});

it('closes a sale from an opening prepayment', function () {
    app(DebtLedgerService::class)->createOpeningBalance($this->customer->id, -500_000, Currency::UZS_ID, '2026-01-01');
    $sale = prepaySale($this->customer, 300_000, '2026-10-05');

    $allocation = PaymentAllocation::query()->where('order_id', $sale->id)->sole();

    expect(prepayState($sale))->toBe(['paid' => 300_000.0, 'remaining' => 0.0, 'status' => 'paid'])
        ->and($allocation->payment_id)->toBeNull()
        ->and($allocation->allocation_type)->toBe('credit')
        ->and(prepayBalance($this->customer))->toBe(-200_000.0);
    expectSalesMatchBalance($this->customer);
});

it('spends an opening prepayment before later payments', function () {
    app(DebtLedgerService::class)->createOpeningBalance($this->customer->id, -100_000, Currency::UZS_ID, '2026-01-01');
    $payment = prepayPayment($this->customer, 100_000, '2026-10-01');
    $sale = prepaySale($this->customer, 150_000, '2026-10-05');

    $allocations = PaymentAllocation::query()->where('order_id', $sale->id)->orderBy('id')->get();

    expect($allocations)->toHaveCount(2)
        ->and($allocations[0]->payment_id)->toBeNull()
        ->and((float) $allocations[0]->amount)->toBe(100_000.0)
        ->and($allocations[1]->payment_id)->toBe($payment->id)
        ->and((float) $allocations[1]->amount)->toBe(50_000.0)
        ->and(prepayBalance($this->customer))->toBe(-50_000.0);
});

it('leaves an opening debt out of the allocation', function () {
    app(DebtLedgerService::class)->createOpeningBalance($this->customer->id, 1_000_000, Currency::UZS_ID, '2026-01-01');
    $sale = prepaySale($this->customer, 300_000, '2026-10-05');
    prepayPayment($this->customer, 300_000, '2026-10-06');

    expect(prepayState($sale))->toBe(['paid' => 300_000.0, 'remaining' => 0.0, 'status' => 'paid'])
        ->and(prepayBalance($this->customer))->toBe(1_000_000.0);
    expectSalesMatchBalance($this->customer);
});

it('reopens the sale when the prepayment is deleted', function () {
    $payment = prepayPayment($this->customer, 10_000_000, '2026-10-01');
    $sale = prepaySale($this->customer, 6_000_000, '2026-10-05');

    $payment->delete();

    expect(prepayState($sale))->toBe(['paid' => 0.0, 'remaining' => 6_000_000.0, 'status' => 'unpaid'])
        ->and(PaymentAllocation::query()->where('customer_id', $this->customer->id)->count())->toBe(0)
        ->and(prepayBalance($this->customer))->toBe(6_000_000.0);
    expectSalesMatchBalance($this->customer);
});

it('reopens part of the sale when the prepayment is reduced', function () {
    $payment = prepayPayment($this->customer, 10_000_000, '2026-10-01');
    $sale = prepaySale($this->customer, 6_000_000, '2026-10-05');

    $payment->update(['amount' => 2_000_000]);

    expect(prepayState($sale))->toBe(['paid' => 2_000_000.0, 'remaining' => 4_000_000.0, 'status' => 'partial']);
    expectSalesMatchBalance($this->customer);
});

it('passes the money of a deleted sale on to the next sale', function () {
    prepayPayment($this->customer, 10_000_000, '2026-10-01');
    $first = prepaySale($this->customer, 6_000_000, '2026-10-05');
    $second = prepaySale($this->customer, 7_000_000, '2026-10-08');

    $first->delete();

    expect(prepayState($second))->toBe(['paid' => 7_000_000.0, 'remaining' => 0.0, 'status' => 'paid'])
        ->and(prepayBalance($this->customer))->toBe(-3_000_000.0);
    expectSalesMatchBalance($this->customer);
});

it('keeps prepayments of different customers apart', function () {
    $other = prepayCustomer('Boshqa mijoz');
    prepayPayment($other, 10_000_000, '2026-10-01');
    $sale = prepaySale($this->customer, 6_000_000, '2026-10-05');

    expect(prepayState($sale))->toBe(['paid' => 0.0, 'remaining' => 6_000_000.0, 'status' => 'unpaid'])
        ->and(prepayBalance($other))->toBe(-10_000_000.0);
});

it('moves the sale to the new customer without leaving a ledger row behind', function () {
    $other = prepayCustomer('Boshqa mijoz');
    prepayPayment($other, 10_000_000, '2026-10-01');
    $sale = prepaySale($this->customer, 6_000_000, '2026-10-05');

    $sale->update(['customer_id' => $other->id]);

    expect(DebtLedger::query()->where('order_id', $sale->id)->pluck('customer_id')->all())->toBe([$other->id])
        ->and(prepayBalance($this->customer))->toBe(0.0)
        ->and(prepayState($sale))->toBe(['paid' => 6_000_000.0, 'remaining' => 0.0, 'status' => 'paid'])
        ->and(prepayBalance($other))->toBe(-4_000_000.0);
    expectSalesMatchBalance($other);
});

it('keeps a single ledger row when the sale date moves later', function () {
    $sale = prepaySale($this->customer, 6_000_000, '2026-10-05');

    $sale->update(['date' => '2026-10-20']);

    expect(DebtLedger::query()->where('order_id', $sale->id)->count())->toBe(1)
        ->and(prepayBalance($this->customer))->toBe(6_000_000.0);
    expectSalesMatchBalance($this->customer);
});

it('gives the same result after a full recalculation', function () {
    app(DebtLedgerService::class)->createOpeningBalance($this->customer->id, -100_000, Currency::UZS_ID, '2026-01-01');
    $old = prepaySale($this->customer, 400_000, '2026-10-01');
    $linked = prepaySale($this->customer, 250_000, '2026-10-03');
    prepayPayment($this->customer, 300_000, '2026-10-03', $linked);
    prepayChange($linked, 20_000, '2026-10-03');
    prepayPayment($this->customer, 150_000, '2026-10-04');
    $later = prepaySale($this->customer, 500_000, '2026-10-09');

    $snapshot = fn (): array => [
        'orders' => array_map(prepayState(...), [$old, $linked, $later]),
        'allocations' => PaymentAllocation::query()->where('customer_id', $this->customer->id)
            ->orderBy('order_id')->orderBy('allocation_date')->orderBy('amount')
            ->get(['payment_id', 'order_id', 'amount', 'allocation_type'])->toArray(),
        'balance' => prepayBalance($this->customer),
    ];
    $before = $snapshot();

    app(RecalculateCustomerPayments::class)->handle($this->customer->id);

    expect($snapshot())->toBe($before)
        ->and($before['orders'][0])->toBe(['paid' => 280_000.0, 'remaining' => 120_000.0, 'status' => 'partial'])
        ->and($before['orders'][1])->toBe(['paid' => 250_000.0, 'remaining' => 0.0, 'status' => 'paid'])
        ->and($before['orders'][2])->toBe(['paid' => 0.0, 'remaining' => 500_000.0, 'status' => 'unpaid'])
        ->and($before['balance'])->toBe(620_000.0);
    expectSalesMatchBalance($this->customer);
});

it('moves a payment to another customer without leaving a ledger row behind', function () {
    $other = prepayCustomer('Boshqa mijoz');
    $sale = prepaySale($this->customer, 6_000_000, '2026-10-05');
    $payment = prepayPayment($this->customer, 6_000_000, '2026-10-06');

    $payment->update(['customer_id' => $other->id]);

    expect(DebtLedger::query()->where('payment_id', $payment->id)->pluck('customer_id')->all())->toBe([$other->id])
        ->and(prepayState($sale))->toBe(['paid' => 0.0, 'remaining' => 6_000_000.0, 'status' => 'unpaid'])
        ->and(prepayBalance($this->customer))->toBe(6_000_000.0)
        ->and(prepayBalance($other))->toBe(-6_000_000.0);
    expectSalesMatchBalance($this->customer);
});

it('keeps a payment with its own customer when its sale moves to another customer', function () {
    $other = prepayCustomer('Boshqa mijoz');
    $sale = prepaySale($this->customer, 6_000_000, '2026-10-05');
    $payment = OrderPayment::query()->create([
        'customer_id' => $this->customer->id,
        'order_id' => $sale->id,
        'currency_id' => Currency::UZS_ID,
        'amount' => 6_000_000,
        'date' => '2026-10-05',
        'cashbox_id' => $this->cashbox->id,
    ]);
    expect(prepayState($sale)['status'])->toBe('paid');

    $sale->update(['customer_id' => $other->id]);

    expect(DebtLedger::query()->where('payment_id', $payment->id)->pluck('customer_id')->all())->toBe([$this->customer->id])
        ->and(prepayState($sale))->toBe(['paid' => 0.0, 'remaining' => 6_000_000.0, 'status' => 'unpaid'])
        ->and(prepayBalance($this->customer))->toBe(-6_000_000.0)
        ->and(prepayBalance($other))->toBe(6_000_000.0);
    expectSalesMatchBalance($other);
});

it('shows on the sale page how much was paid from the customer account', function () {
    Filament::setCurrentPanel('trade');
    $user = User::factory()->create();
    $user->givePermissionTo([
        Permission::findOrCreate('ViewAny:Order', 'web'),
        Permission::findOrCreate('View:Order', 'web'),
    ]);
    $this->actingAs($user);

    prepayPayment($this->customer, 4_000_000, '2026-10-01');
    $prepaid = prepaySale($this->customer, 6_000_000, '2026-10-05');
    prepayPayment($this->customer, 2_000_000, '2026-10-05', $prepaid);
    $linkedOnly = prepaySale($this->customer, 1_000_000, '2026-10-06');
    prepayPayment($this->customer, 1_000_000, '2026-10-06', $linkedOnly);

    expect(app(OrderService::class)->calculatePaidFromCustomerAccount($prepaid))->toBe(4_000_000.0)
        ->and(app(OrderService::class)->calculatePaidFromCustomerAccount($linkedOnly))->toBe(0.0);

    $pageText = fn (Order $order): string => preg_replace('/\s+/u', ' ', strip_tags(
        Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])->html()
    ));

    expect($pageText($prepaid))->toContain('Из оплат клиента 4 000 000 UZS')
        ->and($pageText($linkedOnly))->not->toContain('Из оплат клиента');
});
