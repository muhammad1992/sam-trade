<?php

namespace Modules\Cash\Livewire;

use Ijpatricio\Mingle\Concerns\InteractsWithMingles;
use Ijpatricio\Mingle\Contracts\HasMingles;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Livewire\Component;
use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\CashboxBalance;
use Modules\Cash\Models\Currency;
use Modules\Cash\Models\Expense;
use Modules\Cash\Models\ExpenseCategory;
use Modules\Cash\Models\Income;

class CashApp extends Component implements HasMingles
{
    use InteractsWithMingles;

    public $cashbox_id = null;

    public int $cashbox_category_id = -1;

    public $year = null;

    public $month = null;

    public $date = null;

    public $date_from = null;

    public $date_to = null;

    public $balances = [];

    public function component(): string
    {
        return 'Modules/Cash/resources/js/CashApp/index.js';
    }

    public function mingleData(): array
    {
        $cashboxes = $this->cashboxesQuery()->get();
        $categories = ExpenseCategory::all();
        $currencies = Currency::all();

        // Bazadagi eng eski yilni topish (Income va Expense jadvallaridan)
        $oldestIncomeYear = Income::min(DB::raw('EXTRACT(YEAR FROM date)'));
        $oldestExpenseYear = Expense::min(DB::raw('EXTRACT(YEAR FROM date)'));
        $beginYear = min(array_filter([$oldestIncomeYear, $oldestExpenseYear, now()->year]));

        return [
            'cashboxes' => $cashboxes,
            'categories' => $categories,
            'currencies' => $currencies,
            'cashbox_id' => $this->cashbox_id,
            'begin_year' => (int) $beginYear,
            'current_year' => (int) now()->year,
        ];
    }

    public function filterByYear($year)
    {
        $this->year = $year;
    }

    private function cashboxesQuery(): Builder
    {
        return Cashbox::query()
            ->when($this->cashbox_category_id > 0, fn (Builder $query): Builder => $query->where('category_id', $this->cashbox_category_id));
    }

    public function getBalances()
    {
        return CashboxBalance::selectRaw(
            'cashbox_id,
             SUM(CASE WHEN currency_id = 1 THEN amount ELSE 0 END) AS sum_amount,
             SUM(CASE WHEN currency_id = 2 THEN amount ELSE 0 END) AS usd_amount'
        )
            ->whereIn('cashbox_id', $this->cashboxesQuery()->select('id'))
            ->when($this->cashbox_id != -1, function ($query) {
                return $query->where('cashbox_id', $this->cashbox_id);
            })
            // ->whereBetween('date', [$this->date_from, $this->date_to])
            ->groupBy('cashbox_id')
            ->orderBy('cashbox_id')
            ->get();
    }

    public function getSummaries(string $sortBy = 'balance_uzs'): array
    {
        $cashboxId = $this->cashbox_id > 0 ? $this->cashbox_id : null;

        $balancesBegin = $this->formatByCashboxAndCurrency(
            CashboxBalance::getBalancesByCashbox($this->date_from, $cashboxId, false)
        );

        $balancesEnd = $this->formatByCashboxAndCurrency(
            CashboxBalance::getBalancesByCashbox($this->date_to, $cashboxId)
        );

        $incomes = $this->formatByCashboxAndCurrency(
            $this->getIncomes($this->date_from, $this->date_to, $cashboxId)
        );

        $expenses = $this->formatByCashboxAndCurrency(
            $this->getExpenses($this->date_from, $this->date_to, $cashboxId)
        );

        $cashboxIds = array_unique(
            array_merge(array_keys($balancesBegin), array_keys($balancesEnd), array_keys($incomes), array_keys($expenses))
        );

        $table = [];

        $cashboxes = $this->cashboxesQuery()->whereIn('id', $cashboxIds)
            ->orderBy('id')
            ->select(['id', 'name', 'sort_order'])
            ->get()->toArray();

        foreach ($cashboxes as $cashbox) {
            $row = [
                'cashbox_id' => $cashbox['id'],
                'cashbox_name' => $cashbox['name'],
                'sort_order' => $cashbox['sort_order'],
            ];

            $row['balance_begin'] = $balancesBegin[$cashbox['id']] ?? [];
            $row['balance_end'] = $balancesEnd[$cashbox['id']] ?? [];
            $row['income'] = $incomes[$cashbox['id']] ?? [];
            $row['expense'] = $expenses[$cashbox['id']] ?? [];

            $table[] = $row;
        }

        $currencyId = $sortBy === 'balance_usd' ? Currency::USD_ID : Currency::UZS_ID;
        $sorting = match ($sortBy) {
            'name' => [],
            'sort_order' => [['sort_order', 'asc']],
            default => [fn (array $first, array $second): int => ($second['balance_end'][$currencyId] ?? 0) <=> ($first['balance_end'][$currencyId] ?? 0)],
        };

        return collect($table)->sortBy([
            ...$sorting,
            ['cashbox_name', 'asc'],
            ['cashbox_id', 'asc'],
        ])->values()->all();
    }

    public function getTotalExpenses()
    {
        $cashboxId = $this->cashbox_id > 0 ? $this->cashbox_id : null;

        $expenses = $this->getExpensesTotalByCategories($this->date_from, $this->date_to, $cashboxId);

        return $expenses->groupBy('category_id')
            ->map(function ($item) {
                $amounts = $item->pluck('amount', 'currency_id');
                foreach ($amounts as $currency_id => $amount) {
                    $res[$currency_id] = $amount;
                }

                return $res;
            })
            ->toArray();
    }

    private function getIncomes($date_from, $date_to, $cashboxId): Collection
    {
        $unionQuery = Cashbox::incomesQuery($date_from, $date_to, $cashboxId);

        $incomesQuery = DB::table(DB::raw("({$unionQuery->toRawSql()}) as sub"))
            ->whereIn('cashbox_id', $this->cashboxesQuery()->select('id'))
            ->select(['cashbox_id', 'currency_id'])
            ->selectRaw('SUM(amount) as amount')
            ->groupBy('cashbox_id', 'currency_id');

        return $incomesQuery->get();
    }

    private function getExpenses($date_from, $date_to, $cashboxId): Collection
    {
        $unionQuery = Cashbox::expensesQuery($date_from, $date_to, $cashboxId);

        $expensesQuery = DB::table(DB::raw("({$unionQuery->toRawSql()}) as sub"))
            ->whereIn('cashbox_id', $this->cashboxesQuery()->select('id'))
            ->select(['cashbox_id', 'currency_id'])
            ->selectRaw('SUM(amount) as amount')
            ->groupBy('cashbox_id', 'currency_id');

        return $expensesQuery->get();
    }

    private function getExpensesTotalByCategories($date_from, $date_to, $cashboxId): Collection
    {
        $unionQuery = Cashbox::expensesQuery($date_from, $date_to, $cashboxId);

        $expensesQuery = DB::table(DB::raw("({$unionQuery->toRawSql()}) as sub"))
            ->whereIn('cashbox_id', $this->cashboxesQuery()->select('id'))
            ->select(['category_id', 'currency_id'])
            ->selectRaw('SUM(amount) as amount')
            ->groupBy('category_id', 'currency_id');

        return $expensesQuery->get();
    }

    private function formatByCashboxAndCurrency(Collection $items)
    {
        return $items->groupBy('cashbox_id')
            ->map(function ($item) {
                $amounts = $item->pluck('amount', 'currency_id');
                foreach ($amounts as $currency_id => $amount) {
                    $res[$currency_id] = $amount;
                }

                return $res;
            })
            ->toArray();
    }

    public function setFilters($year, $month, $date_from, $date_to)
    {
        $this->year = $year;
        $this->month = $month;
        $this->date_from = $date_from;
        $this->date_to = $date_to;

        $this->balances = $this->getBalances();

        return true;
    }

    public function loadIncomes()
    {
        $cashboxId = $this->cashbox_id > 0 ? $this->cashbox_id : null;

        $unionQuery = Cashbox::incomesQuery($this->date_from, $this->date_to, $cashboxId);

        $results = DB::table(DB::raw("({$unionQuery->toRawSql()}) as sub"))
            ->whereIn('cashbox_id', $this->cashboxesQuery()->select('id'))
            ->orderBy('date', 'desc')
            ->orderBy('created_at', 'desc')
            ->get();

        $currency_ids = $results
            ->unique('currency_id')
            ->pluck('currency_id')
            ->toArray();

        $currencies = Currency::whereIn('id', $currency_ids)
            ->get(['id', 'code', 'name'])
            ->keyBy('id')
            ->toArray();

        $cashboxes = Cashbox::query()
            ->get(['id', 'name'])
            ->keyBy('id')
            ->toArray();

        $incomes = $results->map(function ($row) use ($currencies, $cashboxes) {
            if ($row->currency_id) {
                $row->currency = $currencies[$row->currency_id];
            } else {
                $row->currency = null;
            }
            if ($row->cashbox_id) {
                $row->cashbox = $cashboxes[$row->cashbox_id];
            } else {
                $row->cashbox = null;
            }
            $row->amount = (float) $row->amount;

            return $row;
        });

        return [
            'incomes' => $incomes,
        ];
    }

    public function loadExpenses()
    {
        $cashboxId = $this->cashbox_id > 0 ? $this->cashbox_id : null;

        $unionQuery = Cashbox::expensesQuery($this->date_from, $this->date_to, $cashboxId);

        $results = DB::table(DB::raw("({$unionQuery->toRawSql()}) as sub"))
            ->whereIn('cashbox_id', $this->cashboxesQuery()->select('id'))
            ->orderBy('date', 'desc')
            ->orderBy('created_at', 'desc')
            ->get();

        $currency_ids = $results
            ->unique('currency_id')
            ->pluck('currency_id')
            ->toArray();

        $currencies = Currency::whereIn('id', $currency_ids)
            ->get(['id', 'code', 'name'])
            ->keyBy('id')
            ->toArray();

        $categories = ExpenseCategory::query()
            ->get(['id', 'name'])
            ->keyBy('id')
            ->toArray();

        $cashboxes = Cashbox::query()
            ->get(['id', 'name'])
            ->keyBy('id')
            ->toArray();

        $expenses = $results->map(function ($row) use ($currencies, $categories, $cashboxes) {
            if ($row->currency_id) {
                $row->currency = $currencies[$row->currency_id];
            } else {
                $row->currency = null;
            }
            if ($row->category_id) {
                $row->category = $categories[$row->category_id];
            } else {
                $row->category = null;
            }
            if ($row->cashbox_id) {
                $row->cashbox = $cashboxes[$row->cashbox_id];
            } else {
                $row->cashbox = null;
            }
            $row->amount = (float) $row->amount;

            return $row;
        });

        return [
            'expenses' => $expenses,
        ];
    }

    public function addIncome($data)
    {
        $rules = [
            'amount' => 'required',
            'currency_id' => 'required',
            'cashbox_id' => 'required',
            'date' => 'required',
            'note' => 'nullable|string',
        ];

        $validator = Validator::make($data, $rules);

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors(),
            ], 422);
        }

        $validated = $validator->validated();

        Income::create($validated);

        return 'success';
    }

    public function updateIncome($data)
    {
        $rules = [
            'id' => 'required',
            'amount' => 'required',
            'currency_id' => 'required',
            'cashbox_id' => 'required',
            'date' => 'required',
            'note' => 'nullable|string',
        ];

        $validator = Validator::make($data, $rules);

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors(),
            ], 422);
        }

        $validated = $validator->validated();

        Income::find($data['id'])->update($validated);

        return 'success';
    }

    public function deleteIncome($id)
    {
        $model = Income::find($id);

        if ($model->exists()) {
            $model->delete();

            return 'success';
        } else {
            return 'not found';
        }
    }

    public function addExpense($data)
    {

        $rules = [
            'amount' => 'required',
            'currency_id' => 'required',
            'category_id' => 'required',
            'cashbox_id' => 'required',
            'date' => 'required',
            'note' => 'nullable|string',
        ];

        $validator = Validator::make($data, $rules);

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors(),
            ], 422);
        }

        $validated = $validator->validated();

        Expense::create($validated);

        return 'success';
    }

    public function updateExpense($data)
    {
        $rules = [
            'id' => 'required',
            'amount' => 'required',
            'currency_id' => 'required',
            'category_id' => 'required',
            'cashbox_id' => 'required',
            'date' => 'required',
            'note' => 'nullable|string',
        ];

        $validator = Validator::make($data, $rules);

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors(),
            ], 422);
        }

        $validated = $validator->validated();

        Expense::find($data['id'])->update($validated);

        return 'success';
    }

    public function deleteExpense($id)
    {
        $model = Expense::find($id);

        if ($model->exists()) {
            $model->delete();

            return 'success';
        } else {
            return 'not found';
        }
    }
}
