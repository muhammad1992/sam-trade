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
    $this->category = CashboxCategory::factory()->create(['name' => 'Retail']);
    $this->otherCategory = CashboxCategory::factory()->create(['name' => 'Wholesale']);
    $this->emptyCategory = CashboxCategory::factory()->create(['name' => 'Empty']);
    $this->cashboxes = collect([
        Cashbox::factory()->create(['category_id' => $this->category->id]),
        Cashbox::factory()->create(['category_id' => $this->category->id]),
        Cashbox::factory()->create(['category_id' => $this->otherCategory->id]),
        Cashbox::factory()->create(['category_id' => null]),
    ]);
});

it('places the category selector before the cashbox selector and filters its options', function () {
    $component = Livewire::test(Cash::class);
    $actions = $component->instance()->getCachedHeaderActions();

    expect($component->instance()->getHeading())->toBe('');

    expect(array_map(fn ($action): string => $action->getName(), $actions))->toBe(['cashbox_category_id', 'cashbox_id']);

    $component
        ->assertSet('cashbox_category_id', -1)
        ->assertActionExists('cashbox_category_id', fn ($action): bool => $action->getOptions()[-1] === 'Все категории')
        ->assertActionExists('cashbox_id', fn ($action): bool => count($action->getOptions()) === 5)
        ->set('cashbox_category_id', $this->category->id)
        ->assertActionExists('cashbox_id', fn ($action): bool => array_keys($action->getOptions()) === [-1, $this->cashboxes[0]->id, $this->cashboxes[1]->id])
        ->set('cashbox_category_id', $this->emptyCategory->id)
        ->assertActionExists('cashbox_id', fn ($action): bool => $action->getOptions() === [-1 => 'Выбрать: Всех'])
        ->set('cashbox_category_id', -1)
        ->assertActionExists('cashbox_id', fn ($action): bool => count($action->getOptions()) === 5);
});

it('preserves compatible cashbox selections and resets incompatible ones', function () {
    Livewire::test(Cash::class)
        ->set('cashbox_id', $this->cashboxes[0]->id)
        ->set('cashbox_category_id', $this->category->id)
        ->assertSet('cashbox_id', $this->cashboxes[0]->id)
        ->set('cashbox_category_id', -1)
        ->assertSet('cashbox_id', $this->cashboxes[0]->id)
        ->set('cashbox_category_id', $this->otherCategory->id)
        ->assertSet('cashbox_id', -1);
});

it('scopes balances summaries transactions and expense totals to the selected category', function (string $category, ?int $cashboxIndex, array $expectedIndexes) {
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
    $app->cashbox_category_id = $category === 'all' ? -1 : $this->{$category}->id;
    $app->cashbox_id = $cashboxIndex === null ? -1 : $this->cashboxes[$cashboxIndex]->id;
    $app->setFilters(2026, 9, '2026-09-01', '2026-09-30');
    $expectedIds = array_map(fn (int $index): int => $this->cashboxes[$index]->id, $expectedIndexes);

    expect($app->getBalances()->pluck('cashbox_id')->all())->toBe($expectedIds)
        ->and(array_column($app->getSummaries(), 'cashbox_id'))->toEqualCanonicalizing($expectedIds)
        ->and($app->loadIncomes()['incomes']->pluck('cashbox_id')->all())->toEqualCanonicalizing($expectedIds)
        ->and($app->loadExpenses()['expenses']->pluck('cashbox_id')->all())->toEqualCanonicalizing($expectedIds);

    $total = array_sum(array_map(fn (int $index): int => ($index + 1) * 10, $expectedIndexes));
    expect((float) ($app->getTotalExpenses()[$expenseCategory->id][$currency->id] ?? 0))->toBe((float) $total);

    foreach ($app->getSummaries() as $row) {
        $index = $this->cashboxes->search(fn (Cashbox $cashbox): bool => $cashbox->id === $row['cashbox_id']);
        expect((float) $row['income'][$currency->id])->toBe((float) (($index + 1) * 100))
            ->and((float) $row['expense'][$currency->id])->toBe((float) (($index + 1) * 10))
            ->and((float) $row['balance_end'][$currency->id])->toBe((float) (($index + 1) * 90));
    }
})->with([
    'all includes uncategorized' => ['all', null, [0, 1, 2, 3]],
    'category with all its cashboxes' => ['category', null, [0, 1]],
    'specific cashbox in category' => ['category', 1, [1]],
    'incompatible cashbox' => ['category', 2, []],
    'empty category' => ['emptyCategory', null, []],
    'uncategorized cashbox without category filter' => ['all', 3, [3]],
]);

it('supplies only cashboxes from the selected category to the cash app', function () {
    $app = app(CashApp::class);
    $app->cashbox_category_id = $this->category->id;

    expect($app->mingleData()['cashboxes']->pluck('id')->all())->toBe([$this->cashboxes[0]->id, $this->cashboxes[1]->id]);

    $app->cashbox_category_id = -1;
    expect($app->mingleData()['cashboxes']->pluck('id')->all())->toBe($this->cashboxes->pluck('id')->all());
});
