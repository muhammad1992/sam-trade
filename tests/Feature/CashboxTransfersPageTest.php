<?php

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Cash\Actions\CalculateCashboxBalanceFromDate;
use Modules\Cash\Export\CashboxTransfersExport;
use Modules\Cash\Filament\Resources\CashboxTransferResource;
use Modules\Cash\Filament\Resources\CashboxTransferResource\Pages\ListCashboxTransfers;
use Modules\Cash\Livewire\CashboxTransfersApp;
use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\CashboxBalance;
use Modules\Cash\Models\CashboxTransfer;
use Modules\Cash\Models\Currency;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Spatie\Permission\Models\Permission;

function cashboxTransfersUser(array $abilities): User
{
    $user = User::factory()->create();
    $user->givePermissionTo(array_map(
        fn (string $ability): Permission => Permission::findOrCreate("{$ability}:CashboxTransfer", 'web'),
        $abilities,
    ));

    return $user;
}

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-11-14 10:00'));
    Filament::setCurrentPanel('cash');
    Currency::query()->forceCreate(['id' => Currency::UZS_ID, 'name' => 'сум', 'code' => 'UZS']);
    Currency::query()->forceCreate(['id' => Currency::USD_ID, 'name' => '$', 'code' => 'USD']);
    $this->office = Cashbox::factory()->create(['name' => 'Офис Нахт', 'status' => Cashbox::STATUS_ACTIVE, 'sort_order' => 1]);
    $this->personal = Cashbox::factory()->create(['name' => 'Жаха забрал в личную кассу', 'status' => Cashbox::STATUS_ACTIVE, 'sort_order' => 2]);
    $this->archived = Cashbox::factory()->create(['name' => 'Старая касса', 'status' => Cashbox::STATUS_ARCHIVE, 'sort_order' => 3]);
    $this->actingAs(cashboxTransfersUser(['ViewAny', 'Create', 'Update', 'Delete', 'Restore', 'RestoreAny']));
    $this->transfer = fn (array $attributes = []): CashboxTransfer => CashboxTransfer::withoutEvents(fn () => CashboxTransfer::factory()->create([
        'date' => '2026-11-13',
        'from_cashbox_id' => $this->office->id,
        'to_cashbox_id' => $this->personal->id,
        'currency_id' => Currency::UZS_ID,
        'amount' => 2935000,
        'note' => null,
        ...$attributes,
    ]));
    $this->validTransfer = [
        'date' => '2026-11-14',
        'from_cashbox_id' => $this->office->id,
        'to_cashbox_id' => $this->personal->id,
        'amount' => 1500000.5,
        'currency_id' => Currency::UZS_ID,
        'note' => null,
    ];
});

it('renders the Mingle transfers page with the cash breadcrumbs', function () {
    Livewire::test(ListCashboxTransfers::class)
        ->assertSuccessful()
        ->assertSeeLivewire(CashboxTransfersApp::class);

    expect(CashboxTransferResource::getPages()['index']->getPage())->toBe(ListCashboxTransfers::class)
        ->and((new ListCashboxTransfers)->getBreadcrumbs())->toBe(['Касса', 'Переводы между кассами']);
});

it('forbids the transfers page without the view permission', function () {
    $this->actingAs(cashboxTransfersUser(['Create']));

    Livewire::test(ListCashboxTransfers::class)->assertForbidden();
});

it('supplies cashboxes, currencies and the create permission to the page', function () {
    $data = app(CashboxTransfersApp::class)->mingleData();

    expect($data['cashboxes'])->toBe([
        ['id' => $this->office->id, 'name' => 'Офис Нахт', 'active' => true],
        ['id' => $this->personal->id, 'name' => 'Жаха забрал в личную кассу', 'active' => true],
        ['id' => $this->archived->id, 'name' => 'Старая касса', 'active' => false],
    ])
        ->and($data['currencies'])->toBe([
            ['id' => Currency::UZS_ID, 'name' => 'сум', 'code' => 'UZS'],
            ['id' => Currency::USD_ID, 'name' => '$', 'code' => 'USD'],
        ])
        ->and($data['today'])->toBe('2026-11-14')
        ->and($data['canCreate'])->toBeTrue();
});

it('loads the transfers of the period newest first with numbers, times and permissions', function () {
    $older = ($this->transfer)(['date' => '2026-11-10', 'note' => 'Зарплата']);
    $this->travelTo(Carbon::parse('2026-11-13 14:25'));
    $newer = ($this->transfer)(['currency_id' => Currency::USD_ID, 'amount' => 305]);
    $deleted = ($this->transfer)(['date' => '2026-11-12']);
    CashboxTransfer::withoutEvents(fn () => $deleted->delete());
    ($this->transfer)(['date' => '2026-10-31']);

    Livewire::test(CashboxTransfersApp::class)
        ->call('loadTransfers', '2026-11-01', '2026-11-30')
        ->assertReturned(fn (array $rows): bool => array_column($rows, 'id') === [$newer->id, $deleted->id, $older->id]
            && $rows[0] === [
                'id' => $newer->id,
                'number' => 'ПК-'.str_pad((string) $newer->id, 4, '0', STR_PAD_LEFT),
                'date' => '2026-11-13',
                'time' => '14:25',
                'from_cashbox_id' => $this->office->id,
                'from_cashbox' => 'Офис Нахт',
                'to_cashbox_id' => $this->personal->id,
                'to_cashbox' => 'Жаха забрал в личную кассу',
                'amount' => 305,
                'currency_id' => Currency::USD_ID,
                'currency' => '$',
                'note' => null,
                'deleted' => false,
                'can_update' => true,
                'can_delete' => true,
                'can_restore' => false,
            ]
            && $rows[1]['deleted'] && $rows[1]['can_restore'] && ! $rows[1]['can_delete']
            && $rows[2]['note'] === 'Зарплата');
});

it('hides deleted transfers and row actions from users who cannot use them', function () {
    $this->actingAs(cashboxTransfersUser(['ViewAny']));
    $transfer = ($this->transfer)();
    $deleted = ($this->transfer)();
    CashboxTransfer::withoutEvents(fn () => $deleted->delete());

    Livewire::test(CashboxTransfersApp::class)
        ->call('loadTransfers', '2026-11-01', '2026-11-30')
        ->assertReturned(fn (array $rows): bool => array_column($rows, 'id') === [$transfer->id]
            && ! $rows[0]['can_update'] && ! $rows[0]['can_delete']);

    expect(app(CashboxTransfersApp::class)->mingleData()['canCreate'])->toBeFalse();
});

it('rejects an invalid period', function (string $from, string $to) {
    Livewire::test(CashboxTransfersApp::class)
        ->call('loadTransfers', $from, $to)
        ->assertHasErrors();
})->with([
    'end before start' => ['2026-11-30', '2026-11-01'],
    'not a date' => ['ноябрь', '2026-11-30'],
]);

it('creates a transfer and recalculates the cashbox balances', function () {
    Livewire::test(CashboxTransfersApp::class)
        ->call('saveTransfer', [...$this->validTransfer, 'note' => '  Инкассация  '])
        ->assertReturned(fn (array $result): bool => $result['success'] && str_starts_with($result['message'], 'Перевод ПК-'));

    $transfer = CashboxTransfer::query()->sole();
    $balance = fn (Cashbox $cashbox): float => (float) CashboxBalance::query()
        ->where('cashbox_id', $cashbox->id)->where('currency_id', Currency::UZS_ID)->value('amount');

    expect($transfer->only(['from_cashbox_id', 'to_cashbox_id', 'currency_id', 'note']))->toBe([
        'from_cashbox_id' => $this->office->id,
        'to_cashbox_id' => $this->personal->id,
        'currency_id' => Currency::UZS_ID,
        'note' => 'Инкассация',
    ])
        ->and((float) $transfer->amount)->toBe(1500000.5)
        ->and($balance($this->personal))->toBe(1500000.5)
        ->and($balance($this->office))->toBe(-1500000.5);
});

it('updates an existing transfer', function () {
    $transfer = ($this->transfer)();

    Livewire::test(CashboxTransfersApp::class)
        ->call('saveTransfer', [
            ...$this->validTransfer,
            'id' => $transfer->id,
            'from_cashbox_id' => $this->personal->id,
            'to_cashbox_id' => $this->office->id,
            'amount' => 10,
            'currency_id' => Currency::USD_ID,
        ])
        ->assertReturned(fn (array $result): bool => $result['success'] && str_ends_with($result['message'], 'обновлён'));

    expect($transfer->fresh()->only(['from_cashbox_id', 'to_cashbox_id', 'currency_id']))->toBe([
        'from_cashbox_id' => $this->personal->id,
        'to_cashbox_id' => $this->office->id,
        'currency_id' => Currency::USD_ID,
    ])->and($transfer->fresh()->date->toDateString())->toBe('2026-11-14');
});

it('clears the balances left on the old date when a transfer is moved to a later date', function () {
    $balanceOn = fn (string $date): float => (float) CashboxBalance::getBalancesByCashbox($date, $this->personal->id)
        ->where('currency_id', Currency::UZS_ID)->value('amount');
    $component = Livewire::test(CashboxTransfersApp::class)
        ->call('saveTransfer', [...$this->validTransfer, 'date' => '2026-11-05', 'amount' => 100]);
    $transfer = CashboxTransfer::query()->sole();

    expect($balanceOn('2026-11-10'))->toBe(100.0);

    $component->call('saveTransfer', [...$this->validTransfer, 'id' => $transfer->id, 'date' => '2026-11-12', 'amount' => 100])
        ->assertReturned(fn (array $result): bool => $result['success']);

    expect($balanceOn('2026-11-10'))->toBe(0.0)
        ->and($balanceOn('2026-11-12'))->toBe(100.0);
});

it('rejects an invalid transfer without saving it', function (Closure $overrides, string $field, string $message) {
    Livewire::test(CashboxTransfersApp::class)
        ->call('saveTransfer', [...$this->validTransfer, ...$overrides->call($this)])
        ->assertReturned(fn (array $result): bool => $result['success'] === false
            && $result['message'] === $message
            && $result['errors'][$field] === [$message]);

    expect(CashboxTransfer::query()->count())->toBe(0);
})->with([
    'same cashbox' => [fn (): array => ['to_cashbox_id' => $this->office->id], 'to_cashbox_id', 'Касса отправителя и касса получателя должны отличаться.'],
    'unknown cashbox' => [fn (): array => ['from_cashbox_id' => 999999], 'from_cashbox_id', 'Касса отправителя не найдена.'],
    'zero amount' => [fn (): array => ['amount' => 0], 'amount', 'Сумма должна быть больше нуля.'],
    'missing amount' => [fn (): array => ['amount' => null], 'amount', 'Укажите сумму перевода.'],
    'missing currency' => [fn (): array => ['currency_id' => null], 'currency_id', 'Выберите валюту.'],
    'invalid date' => [fn (): array => ['date' => '14.11.2026'], 'date', 'Укажите корректную дату перевода.'],
]);

it('requires the matching permission to create or update a transfer', function () {
    $transfer = ($this->transfer)();
    $this->actingAs(cashboxTransfersUser(['ViewAny']));

    Livewire::test(CashboxTransfersApp::class)->call('saveTransfer', $this->validTransfer)->assertForbidden();
    Livewire::test(CashboxTransfersApp::class)->call('saveTransfer', [...$this->validTransfer, 'id' => $transfer->id])->assertForbidden();

    expect(CashboxTransfer::query()->count())->toBe(1);
});

it('soft-deletes the selected transfers and recalculates balances once from the earliest date', function () {
    $first = ($this->transfer)(['date' => '2026-11-05']);
    $second = ($this->transfer)(['date' => '2026-11-12']);
    $kept = ($this->transfer)();
    CalculateCashboxBalanceFromDate::shouldRun()->once()->with('2026-11-05');

    Livewire::test(CashboxTransfersApp::class)
        ->call('deleteTransfers', [$second->id, $first->id])
        ->assertReturned(['success' => true, 'message' => 'Удалено переводов: 2']);

    expect(CashboxTransfer::query()->pluck('id')->all())->toBe([$kept->id])
        ->and(CashboxTransfer::onlyTrashed()->count())->toBe(2);
});

it('does not delete transfers without the delete permission', function () {
    $transfer = ($this->transfer)();
    $this->actingAs(cashboxTransfersUser(['ViewAny']));

    Livewire::test(CashboxTransfersApp::class)
        ->call('deleteTransfers', [$transfer->id])
        ->assertForbidden();

    expect($transfer->fresh()->trashed())->toBeFalse();
});

it('restores a deleted transfer', function () {
    $transfer = ($this->transfer)();
    CashboxTransfer::withoutEvents(fn () => $transfer->delete());

    Livewire::test(CashboxTransfersApp::class)
        ->call('restoreTransfer', $transfer->id)
        ->assertReturned(fn (array $result): bool => $result['success'] && str_ends_with($result['message'], 'восстановлен'));

    expect($transfer->fresh()->trashed())->toBeFalse();
});

it('exports the shown transfers to Excel in their order and keeps notes as text', function () {
    Excel::fake();
    $first = ($this->transfer)(['note' => '=1+1']);
    $second = ($this->transfer)(['date' => '2026-11-12', 'currency_id' => Currency::USD_ID, 'amount' => 305]);

    Livewire::test(CashboxTransfersApp::class)->call('exportTransfers', [$second->id, $first->id]);

    Excel::assertDownloaded('cashbox-transfers-2026-11-14.xlsx', function (CashboxTransfersExport $export) use ($first, $second): bool {
        $cell = (new Spreadsheet)->getActiveSheet()->getCell('G2');
        $export->bindValue($cell, '=1+1');

        return $export->array() === [
            ['ПК-'.str_pad((string) $second->id, 4, '0', STR_PAD_LEFT), '12.11.2026', 'Офис Нахт', 'Жаха забрал в личную кассу', 305.0, '$', ''],
            ['ПК-'.str_pad((string) $first->id, 4, '0', STR_PAD_LEFT), '13.11.2026', 'Офис Нахт', 'Жаха забрал в личную кассу', 2935000.0, 'сум', '=1+1'],
        ] && $cell->getDataType() === DataType::TYPE_STRING;
    });
});
