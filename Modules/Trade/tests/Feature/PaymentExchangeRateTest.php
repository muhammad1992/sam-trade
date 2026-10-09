<?php

use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Modules\Cash\Models\Currency;
use Modules\Cash\Models\CurrencyRate;
use Modules\Trade\Actions\RecalculateCustomerPayments;
use Modules\Trade\Enums\OrderStatusesEnum;
use Modules\Trade\Filament\Resources\Payments\Pages\CreatePayment;
use Modules\Trade\Filament\Resources\Payments\Pages\EditPayment;
use Modules\Trade\Livewire\OrderBarcodeApp;
use Modules\Trade\Models\DebtLedger;
use Modules\Trade\Models\Order;
use Modules\Trade\Models\OrderChange;
use Modules\Trade\Models\OrderPayment;
use Spatie\Permission\Models\Permission;

require_once __DIR__.'/CustomerAccountingHelpers.php';

function setUsdRate(string $date, float $rate): void
{
    CurrencyRate::query()->updateOrCreate(
        ['currency_id' => Currency::USD_ID, 'date' => $date],
        ['rate' => $rate],
    );
}

function paymentLedgerAmount(OrderPayment $payment): float
{
    return (float) DebtLedger::query()->where('payment_id', $payment->id)->sole()->amount;
}

/**
 * @param  list<array<string, mixed>>  $payments
 * @param  list<array<string, mixed>>  $changes
 * @return array<string, mixed>
 */
function rateSaleData(?int $orderId, int $currencyId, float $price, array $payments, array $changes = []): array
{
    return [
        'order_id' => $orderId,
        'date' => '2026-05-14',
        'customer_id' => test()->customer->id,
        'warehouse_id' => test()->warehouse->id,
        'currency_id' => $currencyId,
        'status' => OrderStatusesEnum::NEW->value,
        'discount' => 0,
        'note' => '',
        'items' => [[
            'item_id' => test()->good->id,
            'amount' => 1,
            'price' => $price,
            'warehouse_id' => test()->warehouse->id,
            'barcodes' => '',
        ]],
        'payments' => $payments,
        'changes' => $changes,
    ];
}

beforeEach(function () {
    prepayFixtures();
    $this->customer = prepayCustomer();
    setUsdRate('2026-05-01', 12_000);
    setUsdRate('2026-05-14', 12_200);
});

it('stores the rate table value for the date on every payment and change by default', function () {
    $sale = prepaySale($this->customer, 5_000_000, '2026-05-14');

    expect(prepayPayment($this->customer, 100_000, '2026-05-10')->refresh()->exchange_rate)->toBe(12_000.0)
        ->and(prepayPayment($this->customer, 100_000, '2026-05-14')->refresh()->exchange_rate)->toBe(12_200.0)
        ->and(prepayPayment($this->customer, 100, '2026-05-20', $sale, Currency::USD_ID)->refresh()->exchange_rate)->toBe(12_200.0)
        ->and(prepayChange($sale, 10_000, '2026-05-10')->refresh()->exchange_rate)->toBe(12_000.0);
});

it('keeps a manually entered rate', function () {
    $sale = prepaySale($this->customer, 5_000_000, '2026-05-14');

    expect(prepayPayment($this->customer, 100, '2026-05-14', $sale, Currency::USD_ID, 12_350)->refresh()->exchange_rate)->toBe(12_350.0)
        ->and(prepayChange($sale, 10_000, '2026-05-14', exchangeRate: 12_100)->refresh()->exchange_rate)->toBe(12_100.0);
});

it('converts a payment in another currency with its own rate', function () {
    $sale = prepaySale($this->customer, 10_000_000, '2026-05-14');
    $payment = prepayPayment($this->customer, 300, '2026-05-14', $sale, Currency::USD_ID, 12_350);

    expect(paymentLedgerAmount($payment))->toBe(3_705_000.0)
        ->and(prepayState($sale))->toBe(['paid' => 3_705_000.0, 'remaining' => 6_295_000.0, 'status' => 'partial'])
        ->and(prepayBalance($this->customer))->toBe(6_295_000.0);
});

it('converts a payment in the cheaper currency for a dollar sale with its own rate', function () {
    $sale = prepaySale($this->customer, 100, '2026-05-14', Currency::USD_ID);
    $payment = prepayPayment($this->customer, 1_250_000, '2026-05-14', $sale, Currency::UZS_ID, 12_500);

    expect(paymentLedgerAmount($payment))->toBe(100.0)
        ->and(prepayState($sale))->toBe(['paid' => 100.0, 'remaining' => 0.0, 'status' => 'paid']);
});

it('keeps the customer balance when the rate table is edited after the payment', function () {
    $sale = prepaySale($this->customer, 110_400_000, '2026-05-13', units: 10);
    prepayPayment($this->customer, 72_000_000, '2026-05-14');
    prepayPayment($this->customer, 34_740_000, '2026-05-14', $sale);
    $dollars = prepayPayment($this->customer, 300, '2026-05-14', $sale, Currency::USD_ID);
    expect(prepayBalance($this->customer))->toBe(0.0);

    setUsdRate('2026-05-14', 12_000);
    app(RecalculateCustomerPayments::class)->handle($this->customer->id);

    expect(paymentLedgerAmount($dollars))->toBe(3_660_000.0)
        ->and(prepayBalance($this->customer))->toBe(0.0)
        ->and(prepayState($sale))->toBe(['paid' => 110_400_000.0, 'remaining' => 0.0, 'status' => 'paid']);
});

it('converts the payment again when its own rate is changed', function () {
    $sale = prepaySale($this->customer, 3_660_000, '2026-05-14');
    $payment = prepayPayment($this->customer, 300, '2026-05-14', $sale, Currency::USD_ID);
    expect(prepayBalance($this->customer))->toBe(0.0);

    $payment->update(['exchange_rate' => 12_000]);

    expect(paymentLedgerAmount($payment))->toBe(3_600_000.0)
        ->and(prepayBalance($this->customer))->toBe(60_000.0);
});

it('falls back to the rate table for a payment without a stored rate', function () {
    $sale = prepaySale($this->customer, 3_660_000, '2026-05-14');
    $payment = prepayPayment($this->customer, 300, '2026-05-14', $sale, Currency::USD_ID);

    OrderPayment::query()->toBase()->update(['exchange_rate' => null]);
    setUsdRate('2026-05-14', 12_000);
    app(RecalculateCustomerPayments::class)->handle($this->customer->id);

    expect(paymentLedgerAmount($payment))->toBe(3_600_000.0);
});

it('fills the rate again when it is cleared on an existing payment', function () {
    $payment = prepayPayment($this->customer, 100_000, '2026-05-14', exchangeRate: 12_350);

    $payment->update(['exchange_rate' => null]);

    expect($payment->refresh()->exchange_rate)->toBe(12_200.0);
});

it('converts change given in another currency into the sale currency with its own rate', function () {
    $sale = prepaySale($this->customer, 100, '2026-05-14', Currency::USD_ID);
    prepayPayment($this->customer, 1_464_000, '2026-05-14', $sale, Currency::UZS_ID);
    $change = prepayChange($sale, 250_000, '2026-05-14', Currency::UZS_ID, 12_500);

    $ledger = DebtLedger::query()->where('order_id', $sale->id)->where('reference_type', 'change')->sole();

    expect($change->refresh()->exchange_rate)->toBe(12_500.0)
        ->and($ledger->currency_id)->toBe(Currency::USD_ID)
        ->and((float) $ledger->amount)->toBe(20.0)
        ->and(prepayState($sale))->toBe(['paid' => 100.0, 'remaining' => 0.0, 'status' => 'paid'])
        ->and(prepayBalance($this->customer, Currency::USD_ID))->toBe(0.0)
        ->and(prepayBalance($this->customer, Currency::UZS_ID))->toBe(0.0);
});

it('gives the sale window the table rate and converts with an explicit rate', function () {
    $app = Livewire::test(OrderBarcodeApp::class)->instance();

    expect($app->usdRate('2026-05-10'))->toBe(12_000.0)
        ->and($app->usdRate('2026-05-14'))->toBe(12_200.0)
        ->and($app->usdRate('2026-04-01'))->toBeNull()
        ->and($app->convertPrice(300, Currency::USD_ID, Currency::UZS_ID, '2026-05-14'))->toBe(3_660_000.0)
        ->and($app->convertPrice(300, Currency::USD_ID, Currency::UZS_ID, '2026-05-14', 12_350))->toBe(3_705_000.0)
        ->and($app->convertPrice(1_250_000, Currency::UZS_ID, Currency::USD_ID, '2026-05-14', 12_500))->toBe(100.0);
});

it('saves and reloads the rate of payments and change in the sale window', function () {
    Filament::setCurrentPanel('trade');
    $payment = ['date' => '2026-05-14', 'amount' => 300, 'currency_id' => Currency::USD_ID, 'cashbox_id' => $this->cashbox->id, 'exchange_rate' => 12_350];
    $change = ['date' => '2026-05-14', 'amount' => 5, 'currency_id' => Currency::USD_ID, 'cashbox_id' => $this->cashbox->id, 'exchange_rate' => 12_100];

    Livewire::test(OrderBarcodeApp::class)
        ->call('save', rateSaleData(null, Currency::UZS_ID, 10_000_000, [$payment], [$change]));

    $order = Order::query()->sole();
    $orderData = Livewire::test(OrderBarcodeApp::class, ['orderId' => $order->id])->instance()->mingleData()['orderData'];

    expect($order->payments()->sole()->exchange_rate)->toBe(12_350.0)
        ->and($order->changes()->sole()->exchange_rate)->toBe(12_100.0)
        ->and((float) $order->changes()->sole()->amount_uzs)->toBe(60_500.0)
        ->and($orderData['payments'][0]['exchange_rate'])->toBe(12_350.0)
        ->and($orderData['changes'][0]['exchange_rate'])->toBe(12_100.0);
});

it('keeps the stored rate when the sale is saved again and defaults a missing one', function () {
    Filament::setCurrentPanel('trade');
    $payment = ['date' => '2026-05-14', 'amount' => 300, 'currency_id' => Currency::USD_ID, 'cashbox_id' => $this->cashbox->id, 'exchange_rate' => 12_350];
    Livewire::test(OrderBarcodeApp::class)->call('save', rateSaleData(null, Currency::UZS_ID, 10_000_000, [$payment]));
    $order = Order::query()->sole();
    setUsdRate('2026-05-14', 12_000);

    $reloaded = Livewire::test(OrderBarcodeApp::class, ['orderId' => $order->id])->instance()->mingleData()['orderData']['payments'];
    $withoutRate = ['date' => '2026-05-14', 'amount' => 10, 'currency_id' => Currency::USD_ID, 'cashbox_id' => $this->cashbox->id, 'exchange_rate' => null];
    Livewire::test(OrderBarcodeApp::class, ['orderId' => $order->id])
        ->call('save', rateSaleData($order->id, Currency::UZS_ID, 10_000_000, [...$reloaded, $withoutRate]));

    expect($order->payments()->orderBy('id')->pluck('exchange_rate')->all())->toBe([12_350.0, 12_000.0])
        ->and(prepayBalance($this->customer))->toBe(10_000_000.0 - 300 * 12_350 - 10 * 12_000);
});

describe('payments page', function () {
    beforeEach(function () {
        Filament::setCurrentPanel('trade');
        $user = User::factory()->create();
        $user->givePermissionTo(array_map(
            fn (string $ability) => Permission::findOrCreate("{$ability}:OrderPayment", 'web'),
            ['ViewAny', 'View', 'Create', 'Update'],
        ));
        $this->actingAs($user);
    });

    it('prefills the rate for the payment date and follows a date change', function () {
        $component = Livewire::test(CreatePayment::class);
        expect((float) $component->get('data.exchange_rate'))->toBe(12_200.0);

        $component->set('data.date', '2026-05-10');
        expect((float) $component->get('data.exchange_rate'))->toBe(12_000.0);
    });

    it('creates a payment with a manually entered rate', function () {
        $sale = prepaySale($this->customer, 10_000_000, '2026-05-14');

        Livewire::test(CreatePayment::class)
            ->fillForm(['customer_id' => $this->customer->id])
            ->fillForm([
                'order_id' => $sale->id,
                'date' => '2026-05-14',
                'amount' => 300,
                'currency_id' => Currency::USD_ID,
                'cashbox_id' => $this->cashbox->id,
                'exchange_rate' => 12_350,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $payment = OrderPayment::query()->sole();

        expect($payment->exchange_rate)->toBe(12_350.0)
            ->and(paymentLedgerAmount($payment))->toBe(3_705_000.0);
    });

    it('shows the stored rate on edit and converts again after it is changed', function () {
        $sale = prepaySale($this->customer, 10_000_000, '2026-05-14');
        $payment = prepayPayment($this->customer, 300, '2026-05-14', $sale, Currency::USD_ID);
        setUsdRate('2026-05-14', 12_000);

        $component = Livewire::test(EditPayment::class, ['record' => $payment->getRouteKey()]);
        expect((float) $component->get('data.exchange_rate'))->toBe(12_200.0)
            ->and((int) $component->get('data.customer_id'))->toBe($this->customer->id)
            ->and((int) $component->get('data.order_id'))->toBe($sale->id);

        $component->fillForm(['exchange_rate' => 12_350])
            ->call('save')
            ->assertHasNoFormErrors();

        expect($payment->refresh()->order_id)->toBe($sale->id)
            ->and(paymentLedgerAmount($payment))->toBe(3_705_000.0);
    });
});

describe('backfill of existing payments', function () {
    beforeEach(function () {
        $this->backfill = function (): void {
            OrderPayment::query()->toBase()->update(['exchange_rate' => null]);
            OrderChange::query()->toBase()->update(['exchange_rate' => null]);

            $migration = require module_path('Trade', 'database/migrations/2026_10_09_184046_add_exchange_rate_to_order_payments_and_order_changes.php');
            $migration->backfill();
        };
    });

    it('takes the rate from the ledger when the table no longer reproduces the credited amount', function () {
        $sale = prepaySale($this->customer, 110_400_000, '2026-05-13', units: 10);
        $plain = prepayPayment($this->customer, 72_000_000, '2026-05-14');
        prepayPayment($this->customer, 34_740_000, '2026-05-14', $sale);
        $dollars = prepayPayment($this->customer, 300, '2026-05-14', $sale, Currency::USD_ID);
        setUsdRate('2026-05-14', 12_000);

        ($this->backfill)();
        app(RecalculateCustomerPayments::class)->handle($this->customer->id);

        expect($dollars->refresh()->exchange_rate)->toBe(12_200.0)
            ->and($plain->refresh()->exchange_rate)->toBe(12_000.0)
            ->and(paymentLedgerAmount($dollars))->toBe(3_660_000.0)
            ->and(prepayBalance($this->customer))->toBe(0.0);
    });

    it('reproduces an amount that was divided by an old rate', function () {
        setUsdRate('2026-05-14', 12_060);
        $sale = prepaySale($this->customer, 100, '2026-05-14', Currency::USD_ID);
        $payment = prepayPayment($this->customer, 1_000_000, '2026-05-14', $sale, Currency::UZS_ID);
        expect(paymentLedgerAmount($payment))->toBe(82.92);
        setUsdRate('2026-05-14', 12_000);

        ($this->backfill)();
        app(RecalculateCustomerPayments::class)->handle($this->customer->id);

        expect($payment->refresh()->exchange_rate)->toEqualWithDelta(12_059.8167, 0.0001)
            ->and(paymentLedgerAmount($payment))->toBe(82.92)
            ->and(prepayBalance($this->customer, Currency::USD_ID))->toBe(17.08);
    });

    it('uses the table rate when it still reproduces the credited amount', function () {
        $sale = prepaySale($this->customer, 10_000_000, '2026-05-14');
        $dollars = prepayPayment($this->customer, 300, '2026-05-14', $sale, Currency::USD_ID);
        $change = prepayChange($sale, 10_000, '2026-05-10');
        $beforeAnyRate = prepayPayment($this->customer, 100_000, '2026-04-01');

        ($this->backfill)();

        expect($dollars->refresh()->exchange_rate)->toBe(12_200.0)
            ->and($change->refresh()->exchange_rate)->toBe(12_000.0)
            ->and($beforeAnyRate->refresh()->exchange_rate)->toBeNull();
    });
});
