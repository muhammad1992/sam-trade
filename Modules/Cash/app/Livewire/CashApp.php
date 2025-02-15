<?php

namespace Modules\Cash\Livewire;

use Ijpatricio\Mingle\Concerns\InteractsWithMingles;
use Ijpatricio\Mingle\Contracts\HasMingles;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Livewire\Component;
use Modules\Cash\Models\CashboxBalance;
use Modules\Cash\Models\CashboxTransfer;
use Modules\Cash\Models\Currency;
use Modules\Cash\Models\CurrencyExchange;
use Modules\Cash\Models\Expense;
use Modules\Cash\Models\ExpenseCategory;
use Modules\Cash\Models\Income;
use Modules\Inventory\Models\SalePayment;
use Modules\Repair\Models\RepairPayment;

class CashApp extends Component implements HasMingles
{
    use InteractsWithMingles;

    public $cashbox_id = null;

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
        $categories = ExpenseCategory::all();
        $currencies = Currency::all();

        return [
            'currencies' => $currencies,
            'categories' => $categories,
            'cashbox_id' => $this->cashbox_id,
        ];
    }

    public function filterByYear($year)
    {
        $this->year = $year;
    }

    public function getBalances()
    {
        return CashboxBalance::selectRaw(
            'cashbox_id,
             SUM(CASE WHEN currency_id = 1 THEN amount ELSE 0 END) AS sum_amount,
             SUM(CASE WHEN currency_id = 2 THEN amount ELSE 0 END) AS usd_amount'
        )
            ->when($this->cashbox_id != -1, function ($query) {
                return $query->where('cashbox_id', $this->cashbox_id);
            })
            //->whereBetween('date', [$this->date_from, $this->date_to])
            ->groupBy('cashbox_id')
            ->orderBy('cashbox_id')
            ->get();
    }

    public function getAllBalances()
    {
        $balanceBegin = [];
        $balanceEnd = [];
        $totalIncome = 0;

        if ($this->cashbox_id > 0) {
            $balanceBegin = CashboxBalance::query()
                ->fromQuery('
            SELECT
                cashbox_id,
                currency_id,
                COALESCE(amount, 0) AS balance
            FROM (
                     SELECT
                         cashbox_id,
                         currency_id,
                         amount,
                         ROW_NUMBER() OVER (
                             PARTITION BY currency_id
                             ORDER BY date DESC
                             ) AS rn
                     FROM cashbox_balances
                     WHERE
                         cashbox_id = :cashbox_id
                       AND date < CAST(:from_date AS DATE)
                 ) AS ranked_balances
            WHERE rn = 1
            ', ['from_date' => $this->date_from, 'cashbox_id' => $this->cashbox_id])
                ->groupBy('cashbox_id')
                ->map(function ($item) {
                    $amounts = $item->pluck('balance', 'currency_id');
                    $res = [
                        'cashbox_id' => $item->value('cashbox_id'),
                        'cashbox_name' => $item->value('cashbox_name'),
                    ];
                    foreach ($amounts as $currency_id => $amount) {
                        $res[$currency_id] = $amount;
                    }
                    return $res;
                })->toArray();

            if (empty($balanceBegin)) {
                $balanceBegin[] = [
                    'cashbox_id' => $this->cashbox_id,
                    'cashbox_name' => null,
                    'balance' => 0
                ];
            }

            $balanceEnd = CashboxBalance::query()
                ->fromQuery('
            SELECT
                cashbox_id,
                currency_id,
                COALESCE(amount, 0) AS balance
            FROM (
                     SELECT
                         cashbox_id,
                         currency_id,
                         amount,
                         ROW_NUMBER() OVER (
                             PARTITION BY currency_id
                             ORDER BY date DESC
                             ) AS rn
                     FROM cashbox_balances
                     WHERE
                         cashbox_id = :cashbox_id
                       AND date <= CAST(:date AS DATE)
                 ) AS ranked_balances
            WHERE rn = 1
            ', ['date' => $this->date_to, 'cashbox_id' => $this->cashbox_id])
                ->groupBy('cashbox_id')
                ->map(function ($item) {
                    $amounts = $item->pluck('balance', 'currency_id');
                    $res = [
                        'cashbox_id' => $item->value('cashbox_id'),
                        'cashbox_name' => $item->value('cashbox_name'),
                    ];
                    foreach ($amounts as $currency_id => $amount) {
                        $res[$currency_id] = $amount;
                    }
                    return $res;
                })->toArray();

            if (empty($balanceEnd)) {
                $balanceEnd[] = [
                    'cashbox_id' => $this->cashbox_id,
                    'cashbox_name' => null,
                    'balance' => 0
                ];
            }
        } else {
            $balanceBegin = CashboxBalance::query()
                ->fromQuery('
            SELECT
                cashbox_id,
                currency_id,
                COALESCE(amount, 0) AS balance,
                cashboxes.name as cashbox_name
            FROM (
                     SELECT
                         cashbox_id,
                         currency_id,
                         amount,
                         ROW_NUMBER() OVER (
                             PARTITION BY cashbox_id, currency_id
                             ORDER BY date DESC
                             ) AS rn
                     FROM cashbox_balances
                     WHERE date < CAST(:from_date AS DATE)
                 ) AS ranked_balances
            LEFT JOIN cashboxes ON cashboxes.id = ranked_balances.cashbox_id
            WHERE rn = 1
            ', ['from_date' => $this->date_from])
                ->groupBy('cashbox_id')
                ->map(function ($item) {
                    $amounts = $item->pluck('balance', 'currency_id');
                    $res = [
                        'cashbox_id' => $item->value('cashbox_id'),
                        'cashbox_name' => $item->value('cashbox_name'),
                    ];
                    foreach ($amounts as $currency_id => $amount) {
                        $res[$currency_id] = $amount;
                    }
                    return $res;
                })->toArray();

            if (empty($balanceBegin)) {
                $balanceBegin[] = [
                    'cashbox_id' => null,
                    'cashbox_name' => null,
                    'balance' => 0
                ];
            }

            $balanceEnd = CashboxBalance::query()
                ->fromQuery('
            SELECT
                cashbox_id,
                currency_id,
                COALESCE(amount, 0) AS balance,
                cashboxes.name as cashbox_name
            FROM (
                     SELECT
                         cashbox_id,
                         currency_id,
                         amount,
                         ROW_NUMBER() OVER (
                             PARTITION BY cashbox_id, currency_id
                             ORDER BY date DESC
                             ) AS rn
                     FROM cashbox_balances
                     WHERE date <= CAST(:date AS DATE)
                 ) AS ranked_balances
            LEFT JOIN cashboxes ON cashboxes.id = ranked_balances.cashbox_id
            WHERE rn = 1
            ', ['date' => $this->date_to])
                ->groupBy('cashbox_id')
                ->map(function ($item) {
                    $amounts = $item->pluck('balance', 'currency_id');
                    $res = [
                        'cashbox_id' => $item->value('cashbox_id'),
                        'cashbox_name' => $item->value('cashbox_name'),
                    ];
                    foreach ($amounts as $currency_id => $amount) {
                        $res[$currency_id] = $amount;
                    }
                    return $res;
                })->toArray();

            if (empty($balanceEnd)) {
                $balanceEnd[] = [
                    'cashbox_id' => null,
                    'cashbox_name' => null,
                    'balance' => 0
                ];
            }

            $incomes = Income::where('cashbox_id', $this->cashbox_id)
                ->whereBetween('date', [$this->date_from, $this->date_to])
                ->selectRaw('currency_id, SUM(amount) as total_amount')
                ->groupBy('currency_id')
                ->get();

            $totalIncome = [
                'cashbox_id' => $this->cashbox_id,
                'cashbox_name' => null,
            ];

            foreach ($incomes as $income) {
                $totalIncome[$income->currency_id] = $income->total_amount;
            }

            if (count($incomes) === 0) {
                $totalIncome['balance'] = 0;
            }

            $totalIncome = [$totalIncome];
        }

        return [
            'balances_begin' => array_values($balanceBegin),
            'balances_end' => array_values($balanceEnd),
            'total_income' => array_values($totalIncome),
        ];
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
        $incomeQuery = Income::query();
        if ($this->cashbox_id > 0) {
            $incomeQuery->where('cashbox_id', $this->cashbox_id);
        }
        $incomeQuery->select([
            DB::raw("'incomes' as source"),
            DB::raw('"incomes"."id"::TEXT as id'),
            'date',
            'currency_id',
            DB::raw('NULL as item_id'),
            'amount',
            'note',
            'cashbox_id',
            'created_at',
            DB::raw("'income' as type"),
        ])
            ->whereBetween('date', [$this->date_from, $this->date_to]);

        //todo: repair_payments union casbox_transfers(to_cashbox_id=$this->cashbox_id) union currency_exchanges(to_currency_id=currency_id) and (cashbox_id=$this->cashbox_id)
        $repairPaymentQuery = RepairPayment::query();
        if ($this->cashbox_id > 0) {
            $repairPaymentQuery->where('cashbox_id', $this->cashbox_id);
        }
        $repairPaymentQuery->select([
            DB::raw("'repair_payments' as source"),
            DB::raw('"repair_payments"."id"::TEXT as id'),
            'date',
            'currency_id',
            DB::raw('NULL as item_id'),
            'amount',
            DB::raw('NULL as note'),
            'cashbox_id',
            'created_at',
            DB::raw("'repair_payment' as type"),
        ])->whereBetween('date', [$this->date_from, $this->date_to]);

        $cashboxTransferQuery = CashboxTransfer::query();
        if ($this->cashbox_id > 0) {
            $cashboxTransferQuery->where('to_cashbox_id', $this->cashbox_id);
        }
        $cashboxTransferQuery->select([
            DB::raw("'cashbox_transfers' as source"),
            DB::raw('"cashbox_transfers"."id"::TEXT as id'),
            'date',
            'currency_id',
            DB::raw('NULL as item_id'),
            'amount',
            'note',
            'to_cashbox_id as cashbox_id',
            'created_at',
            DB::raw("'cashbox_transfer' as type"),
        ])->whereBetween('date', [$this->date_from, $this->date_to]);

        $currencyExchangeQuery = CurrencyExchange::query();
        if ($this->cashbox_id > 0) {
            $currencyExchangeQuery->where('cashbox_id', $this->cashbox_id);
        }
        $currencyExchangeQuery->select([
            DB::raw("'currency_exchanges' as source"),
            DB::raw('"currency_exchanges"."id"::TEXT as id'),
            'date',
            'to_currency_id as currency_id',
            DB::raw('NULL as item_id'),
            'to_amount as amount',
            'note',
            'cashbox_id',
            'created_at',
            DB::raw("'currency_exchange' as type"),
        ])->whereBetween('date', [$this->date_from, $this->date_to]);

        $salePaymentQuery = SalePayment::query();
        if ($this->cashbox_id > 0) {
            $salePaymentQuery->where('cashbox_id', $this->cashbox_id);
        }
        $salePaymentQuery->select([
            DB::raw("'sale_payments' as source"),
            DB::raw('"sale_payments"."id"::TEXT as id'),
            'date',
            'currency_id',
            DB::raw('"sale_payments"."sale_id"::TEXT as item_id'),
            'amount',
            DB::raw('NULL as note'),
            'cashbox_id',
            'created_at',
            DB::raw("'sale_payment' as type"),
        ])->whereBetween('date', [$this->date_from, $this->date_to]);

        $unionQuery = $incomeQuery
            ->unionAll($cashboxTransferQuery)
            ->unionAll($currencyExchangeQuery)
            ->unionAll($salePaymentQuery)
            ->unionAll($repairPaymentQuery);

//        $unionQuery->ddRawSql();

        $results = DB::table(DB::raw("({$unionQuery->toSql()}) as sub"))
            ->mergeBindings($unionQuery->getQuery())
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

        $incomes = $results->map(function ($row) use ($currencies) {
            if ($row->currency_id) {
                $row->currency = $currencies[$row->currency_id];
            } else {
                $row->currency = null;
            }
            $row->amount = (float)$row->amount;
            return $row;
        });

        return [
            'incomes' => $incomes,
        ];
    }

    public function loadExpenses()
    {
        $expenseQuery = Expense::query();
        if ($this->cashbox_id > 0) {
            $expenseQuery->where('cashbox_id', $this->cashbox_id);
        }
        $expenseQuery->select([
            DB::raw("'expenses' as source"),
            DB::raw('"expenses"."id"::TEXT as id'),
            'date',
            'currency_id',
            'category_id',
            DB::raw('NULL as item_id'),
            'amount',
            'note',
            'cashbox_id',
            'created_at',
            DB::raw("'expense' as type"),
        ])->whereBetween('date', [$this->date_from, $this->date_to]);

        $cashboxTransferQuery = CashboxTransfer::query();
        if ($this->cashbox_id > 0) {
            $cashboxTransferQuery->where('from_cashbox_id', $this->cashbox_id);
        }
        $cashboxTransferQuery->select([
            DB::raw("'cashbox_transfers' as source"),
            DB::raw('"cashbox_transfers"."id"::TEXT as id'),
            'date',
            'currency_id',
            DB::raw('CAST(NULL AS BIGINT) as category_id'),
            DB::raw('NULL as item_id'),
            'amount',
            'note',
            'from_cashbox_id as cashbox_id',
            'created_at',
            DB::raw("'cashbox_transfer' as type"),
        ])->whereBetween('date', [$this->date_from, $this->date_to]);

        $currencyExchangeQuery = CurrencyExchange::query();
        if ($this->cashbox_id > 0) {
            $currencyExchangeQuery->where('cashbox_id', $this->cashbox_id);
        }
        $currencyExchangeQuery->select([
            DB::raw("'currency_exchanges' as source"),
            DB::raw('"currency_exchanges"."id"::TEXT as id'),
            'date',
            'from_currency_id as currency_id',
            DB::raw('CAST(NULL AS BIGINT) as category_id'),
            DB::raw('NULL as item_id'),
            'from_amount as amount',
            'note',
            'cashbox_id',
            'created_at',
            DB::raw("'currency_exchange' as type"),
        ])->whereBetween('date', [$this->date_from, $this->date_to]);

        $unionQuery = $expenseQuery
            ->unionAll($cashboxTransferQuery)
            ->unionAll($currencyExchangeQuery);

        $results = DB::table(DB::raw("({$unionQuery->toSql()}) as sub"))
            ->mergeBindings($unionQuery->getQuery())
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

        $category_ids = $results
            ->unique('category_id')
            ->pluck('category_id')
            ->toArray();

        $categories = ExpenseCategory::whereIn('id', $category_ids)
            ->get(['id', 'name'])
            ->keyBy('id')
            ->toArray();

//        dd($category_ids);

        $expenses = $results->map(function ($row) use ($currencies, $categories) {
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
            $row->amount = (float)$row->amount;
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
                'errors' => $validator->errors()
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
                'errors' => $validator->errors()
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
                'errors' => $validator->errors()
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
                'errors' => $validator->errors()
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
