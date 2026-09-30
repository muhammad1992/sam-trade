<?php

use Modules\Cash\Livewire\CashApp;
use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\CashboxBalance;
use Modules\Cash\Models\CashboxCategory;
use Modules\Cash\Models\Currency;

beforeEach(function () {
    Currency::query()->forceCreate(['id' => Currency::UZS_ID, 'name' => 'сум', 'code' => 'UZS']);
    Currency::query()->forceCreate(['id' => Currency::USD_ID, 'name' => '$', 'code' => 'USD']);
    $this->category = CashboxCategory::factory()->create();
    $this->cashboxes = collect([
        ['name' => 'Zulu', 'sort_order' => 30, 'uzs' => 100, 'usd' => 500],
        ['name' => 'Alpha', 'sort_order' => 20, 'uzs' => 300, 'usd' => 100],
        ['name' => 'Bravo', 'sort_order' => 10, 'uzs' => 200, 'usd' => 200],
        ['name' => 'Zero', 'sort_order' => 40, 'uzs' => null, 'usd' => 300],
        ['name' => 'Debt', 'sort_order' => 50, 'uzs' => -50, 'usd' => -10],
    ])->map(function (array $data, int $index): Cashbox {
        $cashbox = Cashbox::factory()->create([
            'name' => $data['name'],
            'sort_order' => $data['sort_order'],
            'category_id' => $index < 3 ? $this->category->id : null,
        ]);

        foreach ([Currency::UZS_ID => $data['uzs'], Currency::USD_ID => $data['usd']] as $currencyId => $amount) {
            if ($amount !== null) {
                CashboxBalance::query()->create([
                    'cashbox_id' => $cashbox->id,
                    'currency_id' => $currencyId,
                    'date' => '2026-09-02',
                    'amount' => $amount,
                ]);
            }
        }

        return $cashbox;
    });

    $this->cashApp = app(CashApp::class);
    $this->cashApp->cashbox_id = -1;
    $this->cashApp->setFilters(2026, 9, '2026-09-01', '2026-09-30');
});

it('defaults to the largest closing balance first including missing and negative balances', function () {
    expect(array_column($this->cashApp->getSummaries(), 'cashbox_name'))->toBe([
        'Alpha', 'Bravo', 'Zulu', 'Zero', 'Debt',
    ]);
});

it('sorts cashboxes using the selected option', function (string $sortBy, array $expectedNames) {
    expect(array_column($this->cashApp->getSummaries($sortBy), 'cashbox_name'))->toBe($expectedNames);
})->with([
    'UZS balance' => ['balance_uzs', ['Alpha', 'Bravo', 'Zulu', 'Zero', 'Debt']],
    'USD balance' => ['balance_usd', ['Zulu', 'Zero', 'Bravo', 'Alpha', 'Debt']],
    'name' => ['name', ['Alpha', 'Bravo', 'Debt', 'Zero', 'Zulu']],
    'manual order' => ['sort_order', ['Bravo', 'Alpha', 'Zulu', 'Zero', 'Debt']],
    'invalid option falls back to balance' => ['unknown', ['Alpha', 'Bravo', 'Zulu', 'Zero', 'Debt']],
]);

it('sorts equal balances and manual positions consistently by name', function (string $sortBy) {
    CashboxBalance::query()->where('currency_id', Currency::UZS_ID)->update(['amount' => 100]);
    Cashbox::query()->update(['sort_order' => 10]);
    $this->cashApp->cashbox_category_id = $this->category->id;

    expect(array_column($this->cashApp->getSummaries($sortBy), 'cashbox_name'))->toBe(['Alpha', 'Bravo', 'Zulu']);
})->with(['balance_uzs', 'sort_order']);

it('uses the closing balance for the selected date instead of historical or future balances', function () {
    foreach (['2026-08-31' => 900, '2026-10-01' => 1000] as $date => $amount) {
        CashboxBalance::query()->create([
            'cashbox_id' => $this->cashboxes[0]->id,
            'currency_id' => Currency::UZS_ID,
            'date' => $date,
            'amount' => $amount,
        ]);
    }

    expect(array_column($this->cashApp->getSummaries(), 'cashbox_name'))->toBe(['Alpha', 'Bravo', 'Zulu', 'Zero', 'Debt']);

    $this->cashApp->setFilters(2026, 10, '2026-10-01', '2026-10-31');
    expect(array_column($this->cashApp->getSummaries(), 'cashbox_name'))->toBe(['Zulu', 'Alpha', 'Bravo', 'Zero', 'Debt']);
});

it('preserves category and cashbox filters when sorting', function () {
    $this->cashApp->cashbox_category_id = $this->category->id;
    expect(array_column($this->cashApp->getSummaries('sort_order'), 'cashbox_name'))->toBe(['Bravo', 'Alpha', 'Zulu']);

    $this->cashApp->cashbox_id = $this->cashboxes[0]->id;
    expect(array_column($this->cashApp->getSummaries('name'), 'cashbox_name'))->toBe(['Zulu']);

    $this->cashApp->cashbox_id = $this->cashboxes[3]->id;
    expect($this->cashApp->getSummaries())->toBe([]);
});

it('returns an empty list for a period without any balances or transactions', function () {
    $this->cashApp->setFilters(2026, 8, '2026-08-01', '2026-08-31');

    expect($this->cashApp->getSummaries())->toBe([]);
});
