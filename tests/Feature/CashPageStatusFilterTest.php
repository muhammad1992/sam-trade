<?php

use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Modules\Cash\Filament\Pages\Cash;
use Modules\Cash\Livewire\CashApp;
use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\CashboxBalance;
use Modules\Cash\Models\CashboxCategory;
use Modules\Cash\Models\Currency;
use Modules\Cash\Models\Expense;
use Modules\Cash\Models\ExpenseCategory;
use Modules\Cash\Models\Income;

beforeEach(function () {
    Filament::setCurrentPanel('cash');
    $this->actingAs(User::factory()->create());
    $this->withoutVite();
    $this->category = CashboxCategory::factory()->create();
    $this->cashboxes = collect([
        Cashbox::factory()->create(['category_id' => $this->category->id, 'status' => 'active']),
        Cashbox::factory()->create(['category_id' => $this->category->id, 'status' => 'archive']),
        Cashbox::factory()->create(['category_id' => null, 'status' => 'active']),
        Cashbox::factory()->create(['category_id' => null, 'status' => 'archive']),
    ]);
});

it('only offers active cashboxes in the page selector', function () {
    Livewire::test(Cash::class)
        ->assertActionExists('cashbox_id', fn ($action): bool => array_keys($action->getOptions()) === [-1, $this->cashboxes[0]->id, $this->cashboxes[2]->id])
        ->set('cashbox_category_id', $this->category->id)
        ->assertActionExists('cashbox_id', fn ($action): bool => array_keys($action->getOptions()) === [-1, $this->cashboxes[0]->id]);
});

it('clears an archived cashbox selection when changing category', function () {
    Livewire::test(Cash::class)
        ->set('cashbox_id', $this->cashboxes[1]->id)
        ->set('cashbox_category_id', $this->category->id)
        ->assertSet('cashbox_id', -1);
});

it('excludes archived cashboxes from all cash app data', function (bool $categorized, ?int $cashboxIndex, array $expectedIndexes) {
    $currency = Currency::query()->create(['name' => 'UZS', 'code' => 'UZS']);
    $expenseCategory = ExpenseCategory::factory()->create();

    foreach ($this->cashboxes as $index => $cashbox) {
        $data = [
            'cashbox_id' => $cashbox->id,
            'currency_id' => $currency->id,
            'date' => '2026-09-02',
        ];
        Income::withoutEvents(fn () => Income::factory()->create($data + ['amount' => ($index + 1) * 100]));
        Expense::withoutEvents(fn () => Expense::factory()->create($data + ['amount' => ($index + 1) * 10, 'category_id' => $expenseCategory->id]));
        CashboxBalance::query()->create($data + ['amount' => ($index + 1) * 90]);
    }

    $app = app(CashApp::class);
    $app->cashbox_category_id = $categorized ? $this->category->id : -1;
    $app->cashbox_id = $cashboxIndex === null ? -1 : $this->cashboxes[$cashboxIndex]->id;
    $app->setFilters(2026, 9, '2026-09-01', '2026-09-30');
    $expectedIds = array_map(fn (int $index): int => $this->cashboxes[$index]->id, $expectedIndexes);

    expect($app->getBalances()->pluck('cashbox_id')->all())->toBe($expectedIds)
        ->and(array_column($app->getSummaries(), 'cashbox_id'))->toEqualCanonicalizing($expectedIds)
        ->and($app->loadIncomes()['incomes']->pluck('cashbox_id')->all())->toEqualCanonicalizing($expectedIds)
        ->and($app->loadExpenses()['expenses']->pluck('cashbox_id')->all())->toEqualCanonicalizing($expectedIds);

    $total = array_sum(array_map(fn (int $index): int => ($index + 1) * 10, $expectedIndexes));
    expect((float) ($app->getTotalExpenses()[$expenseCategory->id][$currency->id] ?? 0))->toBe((float) $total);

    $visibleIndexes = $categorized ? [0] : [0, 2];
    $visibleIds = array_map(fn (int $index): int => $this->cashboxes[$index]->id, $visibleIndexes);
    expect($app->mingleData()['cashboxes']->pluck('id')->all())->toBe($visibleIds);
})->with([
    'all categories' => [false, null, [0, 2]],
    'selected category' => [true, null, [0]],
    'selected active cashbox' => [false, 2, [2]],
    'selected archived cashbox' => [false, 3, []],
    'archived cashbox in selected category' => [true, 1, []],
    'active cashbox outside selected category' => [true, 2, []],
]);

it('returns no cashboxes or totals when all cashboxes are archived', function () {
    Cashbox::query()->update(['status' => 'archive']);

    $app = app(CashApp::class);
    $app->cashbox_id = -1;
    $app->setFilters(2026, 9, '2026-09-01', '2026-09-30');

    expect($app->mingleData()['cashboxes'])->toBeEmpty()
        ->and($app->getBalances())->toBeEmpty()
        ->and($app->getSummaries())->toBeEmpty()
        ->and($app->loadIncomes()['incomes'])->toBeEmpty()
        ->and($app->loadExpenses()['expenses'])->toBeEmpty()
        ->and($app->getTotalExpenses())->toBeEmpty();
});
