<?php

use App\Models\User;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Modules\Cash\Filament\Resources\CashboxTransferResource\Pages\CreateCashboxTransfer;
use Modules\Cash\Filament\Resources\CashboxTransferResource\Pages\EditCashboxTransfer;
use Modules\Cash\Livewire\CashboxTransfersApp;
use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\CashboxBalance;
use Modules\Cash\Models\CashboxTransfer;
use Modules\Cash\Models\Currency;

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-10-07'));
    Filament::setCurrentPanel('cash');
    Gate::before(fn (): bool => true);
    $this->actingAs(User::factory()->create());
    Currency::query()->forceCreate(['id' => Currency::UZS_ID, 'name' => 'сум', 'code' => 'UZS']);
    Currency::query()->forceCreate(['id' => Currency::USD_ID, 'name' => '$', 'code' => 'USD']);
    $this->fromCashbox = Cashbox::factory()->create(['name' => 'Main']);
    $this->toCashbox = Cashbox::factory()->create(['name' => 'Reserve']);
});

it('keeps cashbox choices as names and shows the selected cashbox balance below the field', function () {
    $euro = Currency::query()->forceCreate(['id' => 3, 'name' => 'евро', 'code' => 'EUR']);

    foreach ([
        [Currency::UZS_ID, '2026-10-01', 100],
        [Currency::UZS_ID, '2026-10-06', 1250000.75],
        [Currency::UZS_ID, '2026-10-08', 9999999],
        [Currency::USD_ID, '2026-10-07', -150.25],
        [$euro->id, '2026-10-05', 35.5],
    ] as [$currencyId, $date, $amount]) {
        CashboxBalance::query()->create([
            'cashbox_id' => $this->fromCashbox->id,
            'currency_id' => $currencyId,
            'date' => $date,
            'amount' => $amount,
        ]);
    }

    $options = [
        $this->fromCashbox->id => 'Main',
        $this->toCashbox->id => 'Reserve',
    ];

    Livewire::test(CreateCashboxTransfer::class)
        ->assertSchemaStateSet(['date' => '2026-10-07'])
        ->assertFormFieldExists('from_cashbox_id', fn (Select $field): bool => $field->getOptions() === $options)
        ->assertFormFieldExists('to_cashbox_id', fn (Select $field): bool => $field->getOptions() === $options)
        ->assertDontSee('Баланс:')
        ->fillForm(['from_cashbox_id' => $this->fromCashbox->id])
        ->assertFormFieldExists('from_cashbox_id', fn (Select $field): bool => $field->getHelperTextId() !== null)
        ->assertFormFieldExists('to_cashbox_id', fn (Select $field): bool => $field->getHelperTextId() === null)
        ->assertSee('Баланс: 1 250 000,75 UZS · -150,25 USD · 35,50 EUR')
        ->assertDontSee('Баланс: 0,00 UZS · 0,00 USD · 0,00 EUR')
        ->fillForm(['to_cashbox_id' => $this->toCashbox->id])
        ->assertFormFieldExists('to_cashbox_id', fn (Select $field): bool => $field->getHelperTextId() !== null)
        ->assertSee('Баланс: 0,00 UZS · 0,00 USD · 0,00 EUR');
});

it('refreshes the balance when a cashbox is selected and hides it when cleared', function (string $field) {
    foreach ([$this->fromCashbox->id => 100, $this->toCashbox->id => 200] as $cashboxId => $amount) {
        CashboxBalance::query()->create([
            'cashbox_id' => $cashboxId,
            'currency_id' => Currency::UZS_ID,
            'date' => '2026-10-07',
            'amount' => $amount,
        ]);
    }

    Livewire::test(CreateCashboxTransfer::class)
        ->assertFormFieldExists($field, fn (Select $select): bool => $select->isLive())
        ->assertDontSee('Баланс:')
        ->fillForm([$field => $this->fromCashbox->id])
        ->assertSee('Баланс: 100,00 UZS · 0,00 USD')
        ->assertDontSee('Баланс: 200,00 UZS · 0,00 USD')
        ->fillForm([$field => $this->toCashbox->id])
        ->assertSee('Баланс: 200,00 UZS · 0,00 USD')
        ->assertDontSee('Баланс: 100,00 UZS · 0,00 USD')
        ->fillForm([$field => null])
        ->assertFormFieldExists($field, fn (Select $select): bool => $select->getHelperTextId() === null)
        ->assertDontSee('Баланс:');
})->with(['from_cashbox_id', 'to_cashbox_id']);

it('shows zero for cashboxes without balances on or before the date', function () {
    CashboxBalance::query()->create([
        'cashbox_id' => $this->fromCashbox->id,
        'currency_id' => Currency::UZS_ID,
        'date' => '2026-10-08',
        'amount' => 1000,
    ]);

    Livewire::test(CreateCashboxTransfer::class)
        ->fillForm([
            'from_cashbox_id' => $this->fromCashbox->id,
            'to_cashbox_id' => $this->toCashbox->id,
        ])
        ->assertFormFieldExists('from_cashbox_id', fn (Select $field): bool => $field->getHelperTextId() !== null)
        ->assertFormFieldExists('to_cashbox_id', fn (Select $field): bool => $field->getHelperTextId() !== null)
        ->assertSee('Баланс: 0,00 UZS · 0,00 USD')
        ->fillForm(['date' => null])
        ->assertSee('Баланс: 0,00 UZS · 0,00 USD');
});

it('refreshes both balances when the date changes and preserves selected cashboxes', function () {
    foreach ([$this->fromCashbox, $this->toCashbox] as $cashbox) {
        foreach (['2026-10-06' => 100, '2026-10-07' => 200] as $date => $amount) {
            CashboxBalance::query()->create([
                'cashbox_id' => $cashbox->id,
                'currency_id' => Currency::UZS_ID,
                'date' => $date,
                'amount' => $amount,
            ]);
        }
    }

    Livewire::test(CreateCashboxTransfer::class)
        ->assertFormFieldExists('date', fn (DatePicker $field): bool => $field->isLive())
        ->fillForm([
            'from_cashbox_id' => $this->fromCashbox->id,
            'to_cashbox_id' => $this->toCashbox->id,
            'date' => '2026-10-06',
        ])
        ->assertFormFieldExists('from_cashbox_id', fn (Select $field): bool => $field->getHelperTextId() !== null)
        ->assertFormFieldExists('to_cashbox_id', fn (Select $field): bool => $field->getHelperTextId() !== null)
        ->assertSee('Баланс: 100,00 UZS · 0,00 USD')
        ->assertDontSee('Баланс: 200,00 UZS · 0,00 USD')
        ->fillForm(['date' => '2026-10-07'])
        ->assertSee('Баланс: 200,00 UZS · 0,00 USD')
        ->assertDontSee('Баланс: 100,00 UZS · 0,00 USD')
        ->assertSchemaStateSet([
            'from_cashbox_id' => $this->fromCashbox->id,
            'to_cashbox_id' => $this->toCashbox->id,
        ]);
});

it('creates transfers with balances below the selected cashboxes', function () {
    $data = [
        'date' => '2026-10-07',
        'from_cashbox_id' => $this->fromCashbox->id,
        'to_cashbox_id' => $this->toCashbox->id,
        'currency_id' => Currency::UZS_ID,
        'amount' => 100,
    ];

    Livewire::test(CreateCashboxTransfer::class)
        ->assertFormFieldExists('from_cashbox_id', fn (Select $field): bool => $field->getOptions()[$this->fromCashbox->id] === 'Main')
        ->fillForm($data)
        ->assertFormFieldExists('from_cashbox_id', fn (Select $field): bool => $field->getHelperTextId() !== null)
        ->assertFormFieldExists('to_cashbox_id', fn (Select $field): bool => $field->getHelperTextId() !== null)
        ->assertSee('Баланс: 0,00 UZS · 0,00 USD')
        ->call('create')
        ->assertHasNoFormErrors();

    $this->assertDatabaseHas('cashbox_transfers', $data);
});

it('creates transfers from the transfers page dialog and shows the cashbox balance', function () {
    CashboxBalance::query()->create([
        'cashbox_id' => $this->fromCashbox->id,
        'currency_id' => Currency::UZS_ID,
        'date' => '2026-10-07',
        'amount' => 100,
    ]);
    $data = [
        'date' => '2026-10-07',
        'from_cashbox_id' => $this->fromCashbox->id,
        'to_cashbox_id' => $this->toCashbox->id,
        'currency_id' => Currency::UZS_ID,
        'amount' => 100,
    ];

    Livewire::test(CashboxTransfersApp::class)
        ->call('cashboxBalance', $this->fromCashbox->id, '2026-10-07')
        ->assertReturned('Баланс: 100,00 UZS · 0,00 USD')
        ->call('saveTransfer', $data)
        ->assertReturned(fn (array $result): bool => $result['success']);

    $this->assertDatabaseHas('cashbox_transfers', $data);
});

it('shows balances for selected cashboxes when editing and saves their ids', function () {
    $transfer = CashboxTransfer::factory()->create(['date' => '2026-10-07', 'amount' => 100, 'currency_id' => Currency::UZS_ID]);

    Livewire::test(EditCashboxTransfer::class, ['record' => $transfer->id])
        ->assertFormFieldExists('from_cashbox_id', fn (Select $field): bool => $field->getOptionLabel() === $transfer->fromCashbox->name && $field->getHelperTextId() !== null)
        ->assertFormFieldExists('to_cashbox_id', fn (Select $field): bool => $field->getOptionLabel() === $transfer->toCashbox->name && $field->getHelperTextId() !== null)
        ->assertSee('Баланс: -100,00 UZS · 0,00 USD')
        ->assertSee('Баланс: 100,00 UZS · 0,00 USD')
        ->fillForm([
            'from_cashbox_id' => $transfer->to_cashbox_id,
            'to_cashbox_id' => $transfer->from_cashbox_id,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($transfer->fresh()->from_cashbox_id)->toBe($transfer->to_cashbox_id)
        ->and($transfer->fresh()->to_cashbox_id)->toBe($transfer->from_cashbox_id);
});

it('rejects a cashbox id outside the available choices', function (string $field) {
    Livewire::test(CreateCashboxTransfer::class)
        ->fillForm([
            'date' => '2026-10-07',
            'from_cashbox_id' => $this->fromCashbox->id,
            'to_cashbox_id' => $this->toCashbox->id,
            'currency_id' => Currency::UZS_ID,
            'amount' => 100,
            $field => 999999,
        ])
        ->call('create')
        ->assertHasFormErrors([$field => 'in']);

    expect(CashboxTransfer::query()->count())->toBe(0);
})->with(['from_cashbox_id', 'to_cashbox_id']);
