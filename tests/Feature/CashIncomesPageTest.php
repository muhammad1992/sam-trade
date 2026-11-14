<?php

use App\Export\TableExport;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Cash\Filament\Resources\IncomeResource\Pages\ListIncomes;
use Modules\Cash\Livewire\IncomesApp;
use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\CashboxCategory;
use Modules\Cash\Models\CashboxTransfer;
use Modules\Cash\Models\Currency;
use Modules\Cash\Models\CurrencyExchange;
use Modules\Cash\Models\Income;
use Modules\Inventory\Models\Warehouse;
use Modules\Repair\Models\Repair;
use Modules\Repair\Models\RepairPayment;
use Modules\Trade\Models\Customer;
use Modules\Trade\Models\Order;
use Modules\Trade\Models\OrderPayment;
use Spatie\Permission\Models\Permission;

beforeEach(function (): void {
    foreach ([Currency::UZS_ID => 'сум', Currency::USD_ID => '$'] as $id => $name) {
        Currency::query()->forceCreate(['id' => $id, 'name' => $name, 'code' => $id === Currency::UZS_ID ? 'uzs' : 'usd']);
    }

    Filament::setCurrentPanel('trade');
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    $this->allowAll = true;
    Gate::before(fn (): ?bool => $this->allowAll ? true : null);
    $this->withoutVite();

    $this->office = Cashbox::factory()->create(['name' => 'Офис Накт', 'status' => Cashbox::STATUS_ACTIVE]);
    $this->card = Cashbox::factory()->create(['name' => 'Aziz (Humo)', 'status' => Cashbox::STATUS_ACTIVE]);
    $this->customer = Customer::query()->create(['name' => 'Alpha', 'status' => true]);
});

function cashIncome(array $attributes): Income
{
    return Income::withoutEvents(fn (): Income => Income::factory()->create($attributes + [
        'cashbox_id' => test()->office->id,
        'currency_id' => Currency::UZS_ID,
        'note' => null,
    ]));
}

function cashOrderPayment(array $attributes): OrderPayment
{
    return OrderPayment::withoutEvents(fn (): OrderPayment => OrderPayment::query()->create($attributes + [
        'cashbox_id' => test()->office->id,
        'currency_id' => Currency::UZS_ID,
        'customer_id' => test()->customer->id,
        'amount_uzs' => $attributes['amount'],
    ]));
}

function cashIncomeNumber(string $prefix, int $id): string
{
    return $prefix.'-'.str_pad((string) $id, 5, '0', STR_PAD_LEFT);
}

it('renders the incomes page as a Mingle app under the Касса breadcrumb', function (): void {
    $component = Livewire::test(ListIncomes::class)
        ->assertSuccessful()
        ->assertSeeLivewire(IncomesApp::class)
        ->assertDontSeeHtml('class="fi-header-heading"');

    expect($component->instance()->getBreadcrumbs())->toBe(['Касса', 'Приход'])
        ->and($component->instance()->getCachedHeaderActions())->toBeEmpty();
});

it('forbids the incomes page and its data without the view permission', function (): void {
    $this->allowAll = false;

    Livewire::test(ListIncomes::class)->assertForbidden();
    Livewire::test(IncomesApp::class)->assertForbidden();

    $this->user->givePermissionTo(Permission::findOrCreate('ViewAny:Income', 'web'));
    Livewire::test(ListIncomes::class)->assertSuccessful();
    expect(app(IncomesApp::class)->mingleData()['can'])->toBe(['create' => false, 'delete_any' => false]);
});

it('offers the cashbox categories and tells which category every cashbox belongs to', function (): void {
    $cards = CashboxCategory::query()->create(['name' => 'Карты']);
    $offices = CashboxCategory::query()->create(['name' => 'Офисы']);
    $this->card->update(['category_id' => $cards->id]);
    $this->office->update(['category_id' => $offices->id]);

    $data = app(IncomesApp::class)->mingleData();

    expect($data['cashbox_categories'])->toBe([
        ['id' => $cards->id, 'name' => 'Карты'],
        ['id' => $offices->id, 'name' => 'Офисы'],
    ])
        ->and(collect($data['cashboxes'])->pluck('category_id', 'id')->all())->toBe([
            $this->office->id => $offices->id,
            $this->card->id => $cards->id,
        ]);
});

it('lists every cash inflow of the period with its category, description and source link', function (): void {
    $manual = cashIncome(['date' => '2026-11-13', 'amount' => 50000, 'note' => 'Смартсет установка', 'currency_id' => Currency::USD_ID]);
    $order = Order::withoutEvents(fn (): Order => Order::query()->create(['date' => '2026-11-12', 'warehouse_id' => Warehouse::factory()->create()->id, 'currency_id' => Currency::UZS_ID]));
    $sale = cashOrderPayment(['date' => '2026-11-12', 'amount' => 600000, 'order_id' => $order->id]);
    $clientPayment = cashOrderPayment(['date' => '2026-11-11', 'amount' => 1085000, 'note' => 'По договору №114']);
    $transfer = CashboxTransfer::withoutEvents(fn (): CashboxTransfer => CashboxTransfer::query()->create(['date' => '2026-11-10', 'from_cashbox_id' => $this->card->id, 'to_cashbox_id' => $this->office->id, 'currency_id' => Currency::UZS_ID, 'amount' => 760000, 'note' => null]));
    $exchange = CurrencyExchange::withoutEvents(fn (): CurrencyExchange => CurrencyExchange::query()->create(['date' => '2026-11-09', 'cashbox_id' => $this->office->id, 'from_currency_id' => Currency::UZS_ID, 'to_currency_id' => Currency::USD_ID, 'from_amount' => 1270000, 'to_amount' => 100]));
    $repair = Repair::withoutEvents(fn (): Repair => Repair::query()->create());
    $repairPayment = RepairPayment::withoutEvents(fn (): RepairPayment => RepairPayment::query()->create(['repair_id' => $repair->id, 'date' => '2026-11-08', 'currency_id' => Currency::UZS_ID, 'amount' => 52000, 'amount_uzs' => 52000, 'cashbox_id' => $this->card->id, 'for_diagnostics' => true]));
    cashIncome(['date' => '2026-10-20', 'amount' => 1]);

    $result = app(IncomesApp::class)->loadRows('2026-11-01', '2026-11-30');
    $rows = collect($result['rows'])->keyBy('key');

    expect(array_column($result['rows'], 'key'))->toBe([
        "incomes-{$manual->id}",
        "order_payments-{$sale->id}",
        "order_payments-{$clientPayment->id}",
        "cashbox_transfers-{$transfer->id}",
        "currency_exchanges-{$exchange->id}",
        "repair_payments-{$repairPayment->id}",
    ])
        ->and($rows["incomes-{$manual->id}"])->toMatchArray([
            'number' => cashIncomeNumber('ПК', $manual->id),
            'type' => 'other',
            'cashbox_name' => 'Офис Накт',
            'currency' => '$',
            'amount' => 50000.0,
            'note' => 'Смартсет установка',
            'url' => null,
            'can_update' => true,
            'can_delete' => true,
        ])
        ->and($rows["order_payments-{$sale->id}"])->toMatchArray([
            'type' => 'sale',
            'note' => 'Заказ '.cashIncomeNumber('ЗК', $order->id).' · Alpha',
            'can_update' => false,
            'can_delete' => false,
        ])
        ->and($rows["order_payments-{$sale->id}"]['url'])->toEndWith("/orders/{$order->id}")
        ->and($rows["order_payments-{$clientPayment->id}"])->toMatchArray(['type' => 'client_payment', 'note' => 'Alpha · По договору №114'])
        ->and($rows["order_payments-{$clientPayment->id}"]['url'])->toEndWith("/payments/{$clientPayment->id}")
        ->and($rows["cashbox_transfers-{$transfer->id}"])->toMatchArray(['type' => 'transfer', 'cashbox_name' => 'Офис Накт', 'note' => 'Из кассы «Aziz (Humo)»'])
        ->and($rows["currency_exchanges-{$exchange->id}"])->toMatchArray(['type' => 'exchange', 'currency' => '$', 'amount' => 100.0, 'note' => 'Обмен 1 270 000 сум'])
        ->and($rows["repair_payments-{$repairPayment->id}"])->toMatchArray(['type' => 'repair', 'cashbox_name' => 'Aziz (Humo)', 'note' => "Ремонт №{$repair->id} (диагностика)"])
        ->and($result['previous'])->toBe([['type' => 'other', 'cashbox_id' => $this->office->id, 'currency_id' => Currency::UZS_ID, 'amount' => 1.0]]);
});

it('rejects an inverted income period', function (): void {
    expect(fn () => app(IncomesApp::class)->loadRows('2026-11-30', '2026-11-01'))->toThrow(ValidationException::class);
});

it('keeps deleted manual incomes in the recycle bin where they can be restored or removed for good', function (): void {
    $kept = cashIncome(['date' => '2026-11-12', 'amount' => 1000]);
    $restored = cashIncome(['date' => '2026-11-12', 'amount' => 2000]);
    $removed = cashIncome(['date' => '2026-11-12', 'amount' => 3000]);

    Livewire::test(ListIncomes::class)
        ->callAction('deleteSelected', arguments: ['ids' => [$restored->id, $removed->id]])
        ->assertNotified('Удалено приходов: 2')
        ->assertDispatched('list-page-records-changed');

    $app = app(IncomesApp::class);
    expect(array_column($app->loadRows('2026-11-01', '2026-11-30')['rows'], 'id'))->toBe([$kept->id])
        ->and($app->loadRows('2026-11-01', '2026-11-30', true)['rows'])->each->toMatchArray(['trashed' => true, 'can_delete' => false, 'can_restore' => true, 'can_force_delete' => true]);

    Livewire::test(ListIncomes::class)->callAction('restore', arguments: ['record' => $restored->id])->assertDispatched('list-page-records-changed');
    Livewire::test(ListIncomes::class)->callAction('forceDelete', arguments: ['record' => $removed->id])->assertDispatched('list-page-records-changed');

    expect(Income::query()->pluck('id')->sort()->values()->all())->toBe([$kept->id, $restored->id])
        ->and(Income::withTrashed()->find($removed->id))->toBeNull();
});

it('creates and edits a manual income in the Filament modals', function (): void {
    Livewire::test(ListIncomes::class)
        ->callAction('create', data: ['amount' => 500000, 'currency_id' => Currency::UZS_ID, 'date' => '2026-11-14', 'cashbox_id' => $this->office->id, 'note' => 'Возврат аванса'])
        ->assertHasNoActionErrors()
        ->assertDispatched('list-page-records-changed');

    $income = Income::query()->sole();

    Livewire::test(ListIncomes::class)
        ->mountAction('edit', ['record' => $income->id])
        ->fillForm(['amount' => 550000])
        ->callMountedAction()
        ->assertHasNoActionErrors()
        ->assertDispatched('list-page-records-changed');

    expect((float) $income->fresh()->amount)->toBe(550000.0)
        ->and($income->fresh()->note)->toBe('Возврат аванса');
});

it('hides bulk deletion without the delete permission', function (): void {
    $this->allowAll = false;
    $this->user->givePermissionTo(Permission::findOrCreate('ViewAny:Income', 'web'));

    Livewire::test(ListIncomes::class)->assertActionHidden('deleteSelected');
});

it('ignores page actions for incomes that are missing or in the wrong state', function (string $action, bool $trashed): void {
    $income = cashIncome(['date' => '2026-11-12', 'amount' => 1000]);
    if ($trashed) {
        $income->delete();
    }

    Livewire::test(ListIncomes::class)
        ->assertActionHidden($action, ['record' => 999999])
        ->assertActionHidden($action, ['record' => $income->id]);
})->with([
    'edit a deleted income' => ['edit', true],
    'delete a deleted income' => ['delete', true],
    'restore an active income' => ['restore', false],
    'force delete an active income' => ['forceDelete', false],
]);

it('exports the requested inflows of every source in the order shown', function (): void {
    Excel::fake();
    $manual = cashIncome(['date' => '2026-11-13', 'amount' => 50000, 'note' => 'Аванс']);
    $payment = cashOrderPayment(['date' => '2026-11-11', 'amount' => 1085000]);

    Livewire::test(IncomesApp::class)->call('exportIncomes', ["order_payments-{$payment->id}", "incomes-{$manual->id}", 'incomes-999999']);

    Excel::assertDownloaded('prixod-kassa-'.today()->format('Y-m-d').'.xlsx', fn (TableExport $export): bool => array_map(fn (array $row): array => array_values(array_diff_key($row, [3 => true])), $export->array()) === [
        [1, cashIncomeNumber('ОП', $payment->id), '11.11.2026', 'Офис Накт', 'Оплата от клиентов', 'Alpha', 1085000.0, 'сум'],
        [2, cashIncomeNumber('ПК', $manual->id), '13.11.2026', 'Офис Накт', 'Прочие', 'Аванс', 50000.0, 'сум'],
    ]);
});

it('rejects malformed income export keys', function (): void {
    Livewire::test(IncomesApp::class)
        ->call('exportIncomes', ['expenses-1'])
        ->assertHasErrors('keys.0');
});
