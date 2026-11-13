<?php

use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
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
    $this->customer = Customer::query()->create(['name' => 'Ozod aka sklad Ikar', 'address' => 'Бухара, ул. Навои, 10']);
    $this->filters = ['customer_id' => $this->customer->id, 'currency_id' => Currency::UZS_ID, 'start' => '2026-09-01', 'end' => '2026-09-30'];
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

it('calculates chronological opening, turnover and closing balances for one client and currency', function () {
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

    expect($report['rows'])->toHaveCount(5)
        ->and(array_column($report['rows'], 'balance'))->toEqual([920000000, 1160000000, 860000000, 1124000000, 1075725000])
        ->and($report['summary'])->toEqual([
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
        ->and($report['summary']['sales'])->toEqual(0)
        ->and($report['summary']['payments'])->toEqual(1)
        ->and($report['summary']['our_debt'])->toEqual(0.4)
        ->and($report['summary']['customer_debt'])->toEqual(0);
});

it('carries a historical prepayment through an empty period', function () {
    ($this->ledger)(['date' => '2026-08-01', 'amount' => 150, 'type' => 'credit', 'reference_type' => 'payment']);
    $report = app(ReconciliationApp::class)->generate($this->filters);
    expect($report['rows'])->toHaveCount(1)
        ->and($report['summary']['opening'])->toEqual(-150)
        ->and($report['summary']['closing'])->toEqual(-150)
        ->and($report['summary']['debit'])->toEqual(0)
        ->and($report['summary']['our_debt'])->toEqual(150);
});

it('returns zero balances for a customer without history', function () {
    $report = app(ReconciliationApp::class)->generate($this->filters);
    expect($report['rows'])->toHaveCount(1)->and($report['summary']['closing'])->toEqual(0);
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
    $description = 'MA110P × 24, MA309P × 12,5';

    expect($report['rows'][1]['description'])->toBe($description)
        ->and($report['rows'][2]['description'])->toBe('')
        ->and((new ReconciliationExport($report))->array()[1][4])->toBe($description)
        ->and(app(ReconciliationApp::class)->printReport($this->filters))
        ->toContain($description)->not->toContain('Internal order note', 'Internal ledger note');
});

it('does not fall back to notes when a sale has no available order items', function () {
    ($this->ledger)(['description' => 'Internal ledger note']);

    expect(app(ReconciliationApp::class)->generate($this->filters)['rows'][1]['description'])->toBe('—');
});

it('leaves payment and change descriptions blank in the report and exports', function (string $kind, string $type) {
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

it('validates filters for generating and every export', function (string $method, array $invalid, string $field) {
    Livewire::test(ReconciliationApp::class)
        ->call($method, array_merge($this->filters, $invalid))
        ->assertHasErrors([$field]);
})->with(['generate', 'exportExcel', 'exportPdf', 'printReport'])->with([
    'missing client' => [['customer_id' => null], 'customer_id'],
    'unknown client' => [['customer_id' => 999999], 'customer_id'],
    'unknown currency' => [['currency_id' => 999999], 'currency_id'],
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
})->with(['generate', 'exportExcel', 'exportPdf', 'printReport']);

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

it('downloads a real PDF report', function () {
    ($this->ledger)();
    Livewire::test(ReconciliationApp::class)->call('exportPdf', $this->filters)->assertFileDownloaded('reconciliation-2026-09-30.pdf');
    $response = app(ReconciliationApp::class)->exportPdf($this->filters);
    ob_start();
    $response->sendContent();
    $content = ob_get_clean();
    expect($content)->toStartWith('%PDF-')->and(strlen($content))->toBeGreaterThan(1000);
});
