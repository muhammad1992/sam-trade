<?php

use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\Currency;
use Modules\Inventory\Models\Warehouse;
use Modules\Trade\Export\DebtorsExport;
use Modules\Trade\Filament\Resources\DebtorResource\DebtorResource;
use Modules\Trade\Filament\Resources\DebtorResource\Pages\ListDebtors;
use Modules\Trade\Livewire\DebtorsApp;
use Modules\Trade\Models\Customer;
use Modules\Trade\Models\DebtLedger;
use Modules\Trade\Models\Order;
use Modules\Trade\Models\OrderPayment;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Spatie\Permission\Models\Permission;

beforeEach(function () {
    Filament::setCurrentPanel('trade');
    $this->user = User::factory()->create();
    $this->user->givePermissionTo(Permission::findOrCreate('ViewAny:DebtLedger', 'web'));
    $this->actingAs($this->user);

    foreach ([Currency::UZS_ID => 'UZS', Currency::USD_ID => 'USD'] as $id => $code) {
        $currency = new Currency(['name' => $code, 'code' => $code]);
        $currency->id = $id;
        $currency->save();
    }

    $this->customer = Customer::query()->create(['name' => 'Alpha', 'status' => true]);
    $this->ledger = fn (array $attributes = []) => DebtLedger::query()->create(array_merge([
        'customer_id' => $this->customer->id,
        'currency_id' => Currency::UZS_ID,
        'date' => '2026-10-01',
        'type' => 'debit',
        'amount' => 100,
        'balance' => 100,
        'reference_type' => 'order',
    ], $attributes));
});

it('renders the Mingle debtors page without debt creation actions', function () {
    Livewire::test(ListDebtors::class)
        ->assertSuccessful()
        ->assertDontSeeHtml('class="fi-header-heading"')
        ->assertDontSeeHtml('class="fi-breadcrumbs"')
        ->assertDontSee('List Debtors')
        ->assertSeeLivewire(DebtorsApp::class);

    expect(Livewire::test(ListDebtors::class)->instance()->getCachedHeaderActions())->toBeEmpty();
    expect(Livewire::test(ListDebtors::class)->instance()->getBreadcrumbs())->toBeEmpty();
});

it('uses only the latest balance per currency and excludes paid customers', function () {
    ($this->ledger)();
    ($this->ledger)(['type' => 'credit', 'balance' => 70, 'amount' => 30]);
    ($this->ledger)(['currency_id' => Currency::USD_ID, 'balance' => 25]);
    $paid = Customer::query()->create(['name' => 'Paid', 'status' => true]);
    ($this->ledger)(['customer_id' => $paid->id]);
    ($this->ledger)(['customer_id' => $paid->id, 'balance' => 0, 'type' => 'credit']);

    $data = app(DebtorsApp::class)->mingleData();

    expect($data['rows'])->toHaveCount(1)
        ->and($data['rows'][0]['uzs_balance'])->toBe(70.0)
        ->and($data['rows'][0]['usd_balance'])->toBe(25.0)
        ->and($data['summary']['customers'])->toBe(1)
        ->and($data['summary']['uzs'])->toBe(70.0)
        ->and(DebtorResource::getNavigationBadge())->toBe('1');
});

it('does not subtract prepayments in one currency from debt in another', function () {
    ($this->ledger)(['balance' => -500, 'type' => 'credit']);
    ($this->ledger)(['currency_id' => Currency::USD_ID, 'balance' => 20]);

    $data = app(DebtorsApp::class)->mingleData();

    expect($data['rows'][0]['uzs_balance'])->toBe(0)
        ->and($data['summary']['uzs'])->toBe(0)
        ->and($data['summary']['usd'])->toBe(20.0);
});

it('includes unpaid orders without a customer and excludes deleted and paid orders', function () {
    ($this->ledger)();
    $warehouse = Warehouse::factory()->create();
    $createOrder = fn (array $attributes = []) => Order::withoutEvents(fn () => Order::query()->create(array_merge([
        'date' => '2026-10-12',
        'warehouse_id' => $warehouse->id,
        'currency_id' => Currency::USD_ID,
        'remaining_amount' => 50,
        'note' => 'Walk-in order',
    ], $attributes)));
    $orphan = $createOrder();
    $createOrder(['remaining_amount' => 0]);
    $deleted = $createOrder();
    Order::withoutEvents(fn () => $deleted->delete());
    $createOrder(['customer_id' => $this->customer->id]);

    $data = app(DebtorsApp::class)->mingleData();
    $row = collect($data['rows'])->firstWhere('id', -$orphan->id);

    expect($data['rows'])->toHaveCount(2)
        ->and($row['name'])->toBe('Walk-in order')
        ->and($row['debt_date'])->toBe('2026-10-12')
        ->and($row['usd_balance'])->toBe(50.0)
        ->and($data['summary']['orders'])->toBe(1)
        ->and(DebtorResource::getNavigationBadge())->toBe('2');
});

it('shows actual payment dates and only nondeleted payments received this month', function () {
    $this->travelTo(now()->setDate(2026, 11, 13));
    ($this->ledger)();
    $cashbox = Cashbox::factory()->create();
    $payment = fn (array $attributes = []) => OrderPayment::withoutEvents(fn () => OrderPayment::query()->create(array_merge([
        'customer_id' => $this->customer->id,
        'order_id' => null,
        'cashbox_id' => $cashbox->id,
        'currency_id' => Currency::UZS_ID,
        'date' => '2026-11-05',
        'amount' => 30,
    ], $attributes)));
    $payment();
    $payment(['currency_id' => Currency::USD_ID, 'amount' => 5]);
    $payment(['date' => '2026-10-31', 'amount' => 900]);
    $deleted = $payment(['amount' => 800]);
    OrderPayment::withoutEvents(fn () => $deleted->delete());

    $data = app(DebtorsApp::class)->mingleData();

    expect($data['summary']['paid_uzs'])->toBe(30.0)
        ->and($data['summary']['paid_usd'])->toBe(5.0)
        ->and($data['rows'][0]['last_payment_date'])->toBe('2026-11-05')
        ->and($data['rows'][0]['debt_date'])->toBe('2026-10-01');
});

it('shows the latest positive debt date across currencies regardless of insertion order', function () {
    ($this->ledger)(['date' => '2026-10-01']);
    ($this->ledger)(['date' => '2026-11-08', 'currency_id' => Currency::USD_ID]);
    ($this->ledger)(['date' => '2026-10-15']);
    ($this->ledger)(['date' => '2026-11-10', 'type' => 'credit', 'amount' => 20]);
    ($this->ledger)(['date' => '2026-11-12', 'amount' => 0]);
    ($this->ledger)(['date' => '2026-11-13', 'amount' => -10]);

    expect(app(DebtorsApp::class)->mingleData()['rows'][0]['debt_date'])->toBe('2026-11-08');
});

it('only exposes customer and payment links to authorized viewers', function () {
    ($this->ledger)();
    expect(app(DebtorsApp::class)->mingleData()['rows'][0]['url'])->toBeNull()
        ->and(app(DebtorsApp::class)->mingleData()['rows'][0]['payment_url'])->toBeNull();

    $this->user->givePermissionTo(Permission::findOrCreate('View:Customer', 'web'));
    $row = app(DebtorsApp::class)->mingleData()['rows'][0];
    expect($row['url'])->toContain('/customers/'.$this->customer->id)
        ->and($row['payment_url'])->toContain('action=add_payment');
});

it('exports only selected current debtors with numeric amounts', function () {
    Excel::fake();
    ($this->ledger)();
    ($this->ledger)(['date' => '2026-11-08']);
    $other = Customer::query()->create(['name' => 'Other', 'status' => true]);
    ($this->ledger)(['customer_id' => $other->id]);

    Livewire::test(DebtorsApp::class)->call('exportDebtors', [$this->customer->id, -999]);

    Excel::assertDownloaded('debtors-'.today()->format('Y-m-d').'.xlsx', function (DebtorsExport $export): bool {
        expect($export->array())->toHaveCount(1)
            ->and($export->array()[0][1])->toBe('Alpha')
            ->and($export->array()[0][2])->toBe(100.0)
            ->and($export->array()[0][5])->toBe('2026-11-08')
            ->and($export->headings()[5])->toBe('Дата долга');

        return true;
    });
});

it('exports customer names as text even if they look like formulas', function () {
    $export = new DebtorsExport([]);
    $cell = (new Spreadsheet)->getActiveSheet()->getCell('B2');
    $export->bindValue($cell, '=1+1');

    expect($cell->getDataType())->toBe(DataType::TYPE_STRING);
});

it('forbids viewing and exporting debtors without permission', function () {
    $this->actingAs(User::factory()->create());
    Livewire::test(ListDebtors::class)->assertForbidden();
    Livewire::test(DebtorsApp::class)->assertForbidden();
});

it('checks permissions again when exporting after access is revoked', function () {
    $component = Livewire::test(DebtorsApp::class);
    $this->user->revokePermissionTo('ViewAny:DebtLedger');

    $component->call('exportDebtors', [1])->assertForbidden();
});
