<?php

use Modules\Cash\Livewire\CashApp;
use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\CashboxTransfer;
use Modules\Cash\Models\Currency;
use Modules\Cash\Models\CurrencyExchange;
use Modules\Cash\Models\Expense;
use Modules\Cash\Models\ExpenseCategory;
use Modules\Inventory\Models\Warehouse;
use Modules\Trade\Models\Order;
use Modules\Trade\Models\OrderChange;

beforeEach(function () {
    Currency::query()->forceCreate(['id' => Currency::UZS_ID, 'name' => 'сум', 'code' => 'UZS']);
    Currency::query()->forceCreate(['id' => Currency::USD_ID, 'name' => '$', 'code' => 'USD']);
    $this->cashbox = Cashbox::factory()->create();
    $this->expenseCategory = ExpenseCategory::factory()->create();
    $this->cashApp = app(CashApp::class);
    $this->cashApp->cashbox_id = $this->cashbox->id;
    $this->cashApp->setFilters(2026, 10, '2026-10-01', '2026-10-31');
});

it('excludes transfers currency exchanges and sales change from category totals', function (string $source) {
    $data = [
        'date' => '2026-10-15',
        'currency_id' => Currency::UZS_ID,
        'cashbox_id' => $this->cashbox->id,
        'amount' => 50000,
    ];

    if ($source === 'transfer') {
        $toCashbox = Cashbox::factory()->create();
        CashboxTransfer::withoutEvents(fn () => CashboxTransfer::factory()->create([
            'date' => $data['date'],
            'currency_id' => $data['currency_id'],
            'from_cashbox_id' => $this->cashbox->id,
            'to_cashbox_id' => $toCashbox->id,
            'amount' => $data['amount'],
        ]));
    } elseif ($source === 'exchange') {
        CurrencyExchange::withoutEvents(fn () => CurrencyExchange::factory()->create([
            'date' => $data['date'],
            'cashbox_id' => $this->cashbox->id,
            'from_currency_id' => Currency::UZS_ID,
            'to_currency_id' => Currency::USD_ID,
            'from_amount' => $data['amount'],
            'to_amount' => 4,
        ]));
    } else {
        $warehouse = Warehouse::factory()->create();
        $order = Order::withoutEvents(fn () => Order::query()->create([
            'date' => $data['date'],
            'warehouse_id' => $warehouse->id,
            'currency_id' => Currency::UZS_ID,
        ]));
        OrderChange::withoutEvents(fn () => OrderChange::query()->create($data + ['order_id' => $order->id]));
    }

    expect($this->cashApp->getTotalExpenses())->toBeEmpty()
        ->and((float) $this->cashApp->getSummaries()[0]['expense'][Currency::UZS_ID])->toBe(50000.0);
})->with(['transfer', 'exchange', 'sales change']);

it('groups only ordinary expenses by category and currency including uncategorized expenses', function () {
    foreach ([Currency::UZS_ID, Currency::USD_ID] as $currencyId) {
        foreach ([$this->expenseCategory->id, null] as $categoryId) {
            foreach (['2026-10-01', '2026-10-31'] as $date) {
                Expense::withoutEvents(fn () => Expense::factory()->create([
                    'date' => $date,
                    'cashbox_id' => $this->cashbox->id,
                    'currency_id' => $currencyId,
                    'category_id' => $categoryId,
                    'amount' => $currencyId === Currency::UZS_ID ? 100000.25 : 10.50,
                ]));
            }
        }
    }

    $totals = $this->cashApp->getTotalExpenses();

    expect($totals)->toHaveCount(2);

    foreach ([$this->expenseCategory->id, ''] as $categoryId) {
        expect((float) $totals[$categoryId][Currency::UZS_ID])->toBe(200000.50)
            ->and((float) $totals[$categoryId][Currency::USD_ID])->toBe(21.0);
    }
});

it('excludes expenses outside the period from other cashboxes and soft deleted expenses', function (string $excluded) {
    $data = [
        'date' => '2026-10-15',
        'cashbox_id' => $this->cashbox->id,
        'currency_id' => Currency::UZS_ID,
        'category_id' => null,
        'amount' => 100000,
    ];

    if ($excluded === 'before period') {
        $data['date'] = '2026-09-30';
    } elseif ($excluded === 'after period') {
        $data['date'] = '2026-11-01';
    } elseif ($excluded === 'other cashbox') {
        $data['cashbox_id'] = Cashbox::factory()->create()->id;
    }

    Expense::withoutEvents(function () use ($data, $excluded): void {
        $expense = Expense::factory()->create($data);

        if ($excluded === 'deleted') {
            $expense->delete();
        }
    });

    expect($this->cashApp->getTotalExpenses())->toBeEmpty();
})->with(['before period', 'after period', 'other cashbox', 'deleted']);
