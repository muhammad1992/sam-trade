<?php

use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Exceptions\MethodNotFoundException;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\Currency;
use Modules\Inventory\Models\Warehouse;
use Modules\Trade\Database\Factories\GoodFactory;
use Modules\Trade\Export\ReconciliationExport;
use Modules\Trade\Filament\Pages\Reconciliation;
use Modules\Trade\Livewire\ReconciliationApp;
use Modules\Trade\Models\Customer;
use Modules\Trade\Models\DebtLedger;
use Modules\Trade\Models\Order;
use Modules\Trade\Models\OrderItem;
use Modules\Trade\Models\OrderPayment;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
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
    $this->customer = Customer::query()->create(['name' => 'Ozod aka sklad Ikar', 'address' => 'Бухара, ул. Навои, 10']);
    $this->filters = ['customer_id' => $this->customer->id, 'start' => '2026-09-01', 'end' => '2026-09-30'];
    $this->ledger = fn (array $attributes = []) => DebtLedger::withoutEvents(fn () => DebtLedger::query()->create(array_merge([
        'customer_id' => $this->customer->id,
        'currency_id' => Currency::UZS_ID,
        'date' => '2026-09-05',
        'type' => 'debit',
        'amount' => 240000000,
        'balance' => 0,
        'reference_type' => 'order',
        'description' => 'Поставка: MA110P — 24 шт.',
    ], $attributes)));
});

it('registers the Mingle reconciliation page in Finance', function () {
    expect(Reconciliation::getNavigationGroup())->toBe('Финансы')
        ->and(Reconciliation::canAccess())->toBeTrue();
    Livewire::test(Reconciliation::class)->assertSuccessful()->assertSeeLivewire(ReconciliationApp::class);
    expect(app(ReconciliationApp::class)->mingleData()['customers']->pluck('id')->all())->toBe([$this->customer->id]);
});

it('calculates chronological balances independently for every customer currency', function () {
    ($this->ledger)(['date' => '2026-08-31', 'amount' => 920000000, 'is_opening_balance' => true, 'reference_type' => 'opening']);
    ($this->ledger)(['date' => '2026-09-30', 'type' => 'credit', 'amount' => 48275000, 'reference_type' => 'payment']);
    ($this->ledger)(['date' => '2026-09-01']);
    ($this->ledger)(['date' => '2026-09-10', 'type' => 'credit', 'amount' => 300000000, 'reference_type' => 'payment']);
    ($this->ledger)(['date' => '2026-09-15', 'amount' => 264000000]);
    ($this->ledger)(['date' => '2026-10-01', 'amount' => 999]);
    ($this->ledger)(['currency_id' => Currency::USD_ID, 'amount' => 888]);
    $other = Customer::query()->create(['name' => 'Other']);
    ($this->ledger)(['customer_id' => $other->id, 'amount' => 777]);

    $report = app(ReconciliationApp::class)->generate($this->filters);

    expect($report['rows'])->toHaveCount(7)
        ->and(collect($report['rows'])->where('currency_id', Currency::UZS_ID)->pluck('balance')->all())->toEqual([920000000, 1160000000, 860000000, 1124000000, 1075725000])
        ->and(collect($report['rows'])->where('currency_id', Currency::USD_ID)->pluck('balance')->all())->toEqual([0, 888])
        ->and($report['summaries'][1]['closing'])->toEqual(888)
        ->and(collect($report['summaries'][0])->except('currency')->all())->toEqual([
            'opening' => 920000000, 'sales' => 504000000, 'payments' => 348275000,
            'debit' => 504000000, 'credit' => 348275000, 'closing' => 1075725000,
            'customer_debt' => 1075725000, 'our_debt' => 0,
        ]);
});

it('preserves same-day order and includes adjustments, opening entries and change without calling them sales', function () {
    ($this->ledger)(['date' => '2026-09-01', 'amount' => 0.1, 'reference_type' => 'opening', 'is_opening_balance' => true]);
    ($this->ledger)(['date' => '2026-09-01', 'amount' => 0.2, 'reference_type' => 'adjustment']);
    ($this->ledger)(['date' => '2026-09-01', 'amount' => 0.3, 'reference_type' => 'change']);
    ($this->ledger)(['date' => '2026-09-01', 'amount' => 1, 'reference_type' => 'payment', 'type' => 'credit']);

    $report = app(ReconciliationApp::class)->generate($this->filters);

    expect(array_column($report['rows'], 'balance'))->toEqual([0, 0.1, 0.3, 0.6, -0.4])
        ->and($report['summaries'][0]['sales'])->toEqual(0)
        ->and($report['summaries'][0]['payments'])->toEqual(1)
        ->and($report['summaries'][0]['our_debt'])->toEqual(0.4)
        ->and($report['summaries'][0]['customer_debt'])->toEqual(0);

    $exportRows = collect((new ReconciliationExport($report))->array());
    expect($exportRows->first(fn (array $row): bool => $row[4] === 'Сумма продаж')[5])->toEqual(0)
        ->and($exportRows->first(fn (array $row): bool => $row[4] === 'Сумма оплат')[5])->toEqual(1)
        ->and(app(ReconciliationApp::class)->printReport($this->filters))
        ->toContain('Сумма продаж: <strong>0,00</strong>', 'Сумма оплат: <strong>1,00</strong>')
        ->not->toContain('Дебет', 'Кредит');
});

it('carries a historical prepayment through an empty period', function () {
    ($this->ledger)(['date' => '2026-08-01', 'amount' => 150, 'type' => 'credit', 'reference_type' => 'payment']);
    $report = app(ReconciliationApp::class)->generate($this->filters);
    expect($report['rows'])->toHaveCount(1)
        ->and($report['summaries'][0]['opening'])->toEqual(-150)
        ->and($report['summaries'][0]['closing'])->toEqual(-150)
        ->and($report['summaries'][0]['debit'])->toEqual(0)
        ->and($report['summaries'][0]['our_debt'])->toEqual(150);
});

it('keeps historical balances and prepayments separate across currencies in all exports', function (string $usdCode) {
    Currency::query()->whereKey(Currency::USD_ID)->update(['code' => $usdCode]);
    ($this->ledger)(['date' => '2026-08-31', 'amount' => 100]);
    ($this->ledger)(['date' => '2026-08-31', 'currency_id' => Currency::USD_ID, 'type' => 'credit', 'amount' => 50, 'reference_type' => 'payment']);
    ($this->ledger)(['amount' => 40]);
    ($this->ledger)(['date' => '2026-09-30', 'amount' => 20, 'type' => 'credit', 'reference_type' => 'payment']);

    $report = app(ReconciliationApp::class)->generate($this->filters);
    $summaries = collect($report['summaries'])->keyBy('currency.id');

    expect($summaries[Currency::UZS_ID]['closing'])->toEqual(120)
        ->and($summaries[Currency::UZS_ID]['customer_debt'])->toEqual(120)
        ->and($summaries[Currency::USD_ID]['closing'])->toEqual(-50)
        ->and($summaries[Currency::USD_ID]['our_debt'])->toEqual(50)
        ->and($summaries[Currency::USD_ID]['customer_debt'])->toEqual(0);

    $rows = (new ReconciliationExport($report))->array();
    expect($rows[0][7])->toBe('UZS')
        ->and($rows[1][7])->toBe('$')
        ->and(collect($rows)->filter(fn (array $row): bool => $row[4] === 'Сальдо на конец периода')->map(fn (array $row): array => [$row[6], $row[7]])->values()->all())
        ->toEqual([[120, 'UZS'], [-50, '$']])
        ->and(array_column($rows, 7))->not->toContain('USD', 'usd')
        ->and(app(ReconciliationApp::class)->printReport($this->filters))
        ->toContain('120,00 UZS', '-50,00 $', '50,00 $', '<td>$</td>', '<h2>$</h2>')
        ->not->toContain('USD', 'usd');

    $response = app(ReconciliationApp::class)->exportExcel($this->filters);
    $sheet = IOFactory::load($response->getFile()->getPathname())->getActiveSheet();
    expect($sheet->getCell('H6')->getValue())->toBe('$')
        ->and($sheet->getCell('G6')->getValue())->toEqual(-50);
})->with(['USD', 'usd']);

it('does not include currencies belonging only to future operations or another client', function () {
    ($this->ledger)(['amount' => 100]);
    ($this->ledger)(['date' => '2026-10-01', 'currency_id' => Currency::USD_ID]);
    $other = Customer::query()->create(['name' => 'Other']);
    ($this->ledger)(['customer_id' => $other->id, 'currency_id' => Currency::USD_ID]);

    $report = app(ReconciliationApp::class)->generate($this->filters);

    expect(array_column($report['rows'], 'currency_code'))->toBe(['UZS', 'UZS'])
        ->and($report['summaries'])->toHaveCount(1);
});

it('returns an empty report for a customer without history', function () {
    $report = app(ReconciliationApp::class)->generate($this->filters);
    expect($report['rows'])->toBeEmpty()->and($report['summaries'])->toBeEmpty();
});

it('includes available customer INNs and address in the reconciliation card data', function () {
    $this->customer->update(['inn' => ['001234567', '987654321']]);

    $report = app(ReconciliationApp::class)->generate($this->filters);

    expect($report['customer']['inn'])->toBe(['001234567', '987654321'])
        ->and($report['customer']['address'])->toBe('Бухара, ул. Навои, 10');

    $this->customer->update(['inn' => null, 'address' => null]);
    $report = app(ReconciliationApp::class)->generate($this->filters);

    expect($report['customer']['inn'])->toBeNull()
        ->and($report['customer']['address'])->toBeNull();
});

it('summarizes sold models and combined quantities instead of notes in the report and exports', function () {
    $warehouse = Warehouse::factory()->create();
    $order = Order::withoutEvents(fn () => Order::query()->create([
        'customer_id' => $this->customer->id,
        'warehouse_id' => $warehouse->id,
        'currency_id' => Currency::UZS_ID,
        'date' => '2026-09-05',
        'note' => 'Internal order note',
    ]));
    $firstGood = GoodFactory::new()->create(['name' => 'MA110P']);
    $secondGood = GoodFactory::new()->create(['name' => 'MA309P']);
    $item = fn (int $goodId, float $amount) => OrderItem::withoutEvents(fn () => OrderItem::query()->create([
        'order_id' => $order->id,
        'item_id' => $goodId,
        'warehouse_id' => $warehouse->id,
        'amount' => $amount,
        'price' => 100,
    ]));
    $item($firstGood->id, 10);
    $item($secondGood->id, 12.5);
    $item($firstGood->id, 14);
    $deleted = $item($firstGood->id, 100);
    OrderItem::withoutEvents(fn () => $deleted->delete());
    ($this->ledger)(['order_id' => $order->id, 'description' => 'Internal ledger note']);
    ($this->ledger)(['order_id' => $order->id, 'reference_type' => 'payment', 'type' => 'credit', 'description' => 'Оплата от клиента']);

    $report = app(ReconciliationApp::class)->generate($this->filters);
    $description = "MA110P × 24 шт\nMA309P × 12,5 шт";

    expect($report['rows'][1]['description'])->toBe($description)
        ->and($report['rows'][2]['description'])->toBe('')
        ->and((new ReconciliationExport($report))->array()[1][4])->toBe($description)
        ->and(app(ReconciliationApp::class)->printReport($this->filters))
        ->toContain($description)->not->toContain('Internal order note', 'Internal ledger note');

    $response = app(ReconciliationApp::class)->exportExcel($this->filters);
    $sheet = IOFactory::load($response->getFile()->getPathname())->getActiveSheet();
    expect($sheet->getCell('E6')->getValue())->toBe($description)
        ->and($sheet->getStyle('E6')->getAlignment()->getWrapText())->toBeTrue();
});

it('does not fall back to notes when a sale has no available order items', function () {
    ($this->ledger)(['description' => 'Internal ledger note']);

    expect(app(ReconciliationApp::class)->generate($this->filters)['rows'][1]['description'])->toBe('—');
});

it('leaves descriptions blank for payments without a linked payment and for change', function (string $kind, string $type) {
    ($this->ledger)(['reference_type' => $kind, 'type' => $type, 'description' => 'Hidden operation description']);

    $report = app(ReconciliationApp::class)->generate($this->filters);

    expect($report['rows'][1]['kind'])->toBe($kind)
        ->and($report['rows'][1]['description'])->toBe('')
        ->and((new ReconciliationExport($report))->array()[1][4])->toBe('')
        ->and(app(ReconciliationApp::class)->printReport($this->filters))->not->toContain('Hidden operation description');
})->with([
    'payment' => ['payment', 'credit'],
    'change' => ['change', 'debit'],
]);

it('shows the payment cashbox name in descriptions on the page and in exports', function () {
    $cashbox = Cashbox::factory()->create(['name' => 'Основная касса']);
    $payment = OrderPayment::withoutEvents(fn () => OrderPayment::query()->create([
        'customer_id' => $this->customer->id,
        'order_id' => null,
        'date' => '2026-09-05',
        'currency_id' => Currency::UZS_ID,
        'cashbox_id' => $cashbox->id,
        'amount' => 100,
        'note' => 'Internal payment note',
    ]));
    ($this->ledger)([
        'payment_id' => $payment->id,
        'reference_type' => 'payment',
        'type' => 'credit',
        'amount' => 100,
        'description' => 'Internal ledger note',
    ]);

    $report = app(ReconciliationApp::class)->generate($this->filters);

    expect($report['rows'][1]['description'])->toBe('Основная касса')
        ->and((new ReconciliationExport($report))->array()[1][4])->toBe('Основная касса')
        ->and(app(ReconciliationApp::class)->printReport($this->filters))
        ->toContain('Основная касса')->not->toContain('Internal payment note', 'Internal ledger note');
});

it('validates filters for generating and every export', function (string $method, array $invalid, string $field) {
    Livewire::test(ReconciliationApp::class)
        ->call($method, array_merge($this->filters, $invalid))
        ->assertHasErrors([$field]);
})->with(['generate', 'exportExcel', 'printReport'])->with([
    'missing client' => [['customer_id' => null], 'customer_id'],
    'unknown client' => [['customer_id' => 999999], 'customer_id'],
    'missing end date' => [['end' => null], 'end'],
    'invalid date' => [['start' => '2026-02-30'], 'start'],
    'reversed period' => [['end' => '2026-08-31'], 'end'],
]);

it('forbids the page and component without debt ledger permission', function () {
    $this->actingAs(User::factory()->create());
    expect(Reconciliation::canAccess())->toBeFalse();
    Livewire::test(Reconciliation::class)->assertForbidden();
    Livewire::test(ReconciliationApp::class)->assertForbidden();
});

it('rechecks permissions on every action', function (string $method) {
    $component = Livewire::test(ReconciliationApp::class);
    $this->user->revokePermissionTo('ViewAny:DebtLedger');
    $component->call($method, $this->filters)->assertForbidden();
})->with(['generate', 'exportExcel', 'printReport']);

it('exports the complete report with numeric amounts and safe text cells', function () {
    Excel::fake();
    ($this->ledger)();
    Livewire::test(ReconciliationApp::class)->call('exportExcel', $this->filters);
    Excel::assertDownloaded('reconciliation-2026-09-30.xlsx', function (ReconciliationExport $export): bool {
        expect($export->headings()[1])->toBe(['Клиент', 'Ozod aka sklad Ikar'])
            ->and($export->array()[1][5])->toEqual(240000000)
            ->and($export->array()[4][6])->toEqual(240000000);
        $cell = (new Spreadsheet)->getActiveSheet()->getCell('B2');
        $export->bindValue($cell, '=1+1');
        expect($cell->getDataType())->toBe(DataType::TYPE_STRING);

        return true;
    });
});

it('prints all operations and escapes client text without tax identifiers', function () {
    $this->customer->update(['name' => '<script>alert(1)</script>']);
    ($this->ledger)();
    $html = app(ReconciliationApp::class)->printReport($this->filters);
    expect($html)->toContain('&lt;script&gt;', '240 000 000,00', 'Сальдо на начало периода', 'Бухара')
        ->not->toContain('<script>', 'ИНН', 'ОКЭД');
});

it('does not expose a PDF export action', function () {
    expect(fn () => Livewire::test(ReconciliationApp::class)->call('exportPdf', $this->filters))
        ->toThrow(MethodNotFoundException::class);
});
