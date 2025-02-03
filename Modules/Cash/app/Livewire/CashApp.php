<?php

namespace Modules\Cash\Livewire;

use Ijpatricio\Mingle\Concerns\InteractsWithMingles;
use Ijpatricio\Mingle\Contracts\HasMingles;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Livewire\Component;
use Modules\Cash\Models\CashboxTransfer;
use Modules\Cash\Models\Currency;
use Modules\Cash\Models\CurrencyExchange;
use Modules\Cash\Models\Expense;
use Modules\Cash\Models\ExpenseCategory;
use Modules\Cash\Models\Income;
use Modules\Repair\Models\RepairPayment;

class CashApp extends Component implements HasMingles
{
    use InteractsWithMingles;

    public $cashbox_id = null;

    public $year = null;
    public $month = null;

    public $date_from = null;
    public $date_to = null;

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

    public function setFilters($year, $month)
    {
        $this->year = $year;
        $this->month = $month;

        return true;
    }

    public function loadIncomes()
    {
        //todo: repair_payments union casbox_transfers(to_cashbox_id=$this->cashbox_id) union currency_exchanges(to_currency_id=currency_id) and (cashbox_id=$this->cashbox_id)
        $repairPaymentQuery = RepairPayment::query();
        if ($this->cashbox_id > 0) {
            $repairPaymentQuery->where('cashbox_id', $this->cashbox_id);
        }
        $repairPaymentQuery->select([
            DB::raw("'repair_payments' as source"),
            DB::raw('"repair_payments"."id"::TEXT as id'),
            'date',
            DB::raw('NULL as currency_id'), // NULL for currency_id
            DB::raw('NULL as item_id'),
            'amount',
            DB::raw('NULL as note'),
            DB::raw("'repair_payment' as type"),
        ])
            ->whereYear('date', $this->year)
            ->whereMonth('date', $this->month);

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
            DB::raw("'cashbox_transfer' as type"),
        ])
            ->whereYear('date', $this->year)
            ->whereMonth('date', $this->month);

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
            DB::raw("'currency_exchange' as type"),
        ])
            ->whereYear('date', $this->year)
            ->whereMonth('date', $this->month);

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
            DB::raw("'income' as type"),
        ])
            ->whereYear('date', $this->year)
            ->whereMonth('date', $this->month);

        $unionQuery = $repairPaymentQuery
            ->unionAll($cashboxTransferQuery)
            ->unionAll($currencyExchangeQuery)
            ->unionAll($incomeQuery);

//        $unionQuery->ddRawSql();

        $results = DB::table(DB::raw("({$unionQuery->toSql()}) as sub"))
            ->mergeBindings($unionQuery->getQuery())
            ->orderBy('date', 'desc')
            ->get();

        $incomes = $results->map(function ($row) {
            if ($row->currency_id) {
                $currency = Currency::find($row->currency_id);
                $row->currency = $currency ? $currency->only(['id', 'code', 'name']) : null;
            } else {
                $row->currency = null;
            }
            return $row;
        });

//        dd($incomes);

        return [
            'incomes' => $incomes,
        ];
    }

    public function loadExpenses()
    {

        $repairPaymentQuery = RepairPayment::query();
        if ($this->cashbox_id > 0) {
            $repairPaymentQuery->where('cashbox_id', $this->cashbox_id);
        }
        $repairPaymentQuery->select([
            DB::raw("'repair_payments' as source"),
            DB::raw('"repair_payments"."id"::TEXT as id'),
            'date',
            DB::raw('NULL as currency_id'),
            DB::raw('CAST(NULL AS BIGINT) as category_id'),
            DB::raw('NULL as item_id'),
            'amount',
            DB::raw('NULL as note'),
            DB::raw("'repair_payment' as type"),
        ])
            ->whereYear('date', $this->year)
            ->whereMonth('date', $this->month);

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
            DB::raw("'cashbox_transfer' as type"),
        ])
            ->whereYear('date', $this->year)
            ->whereMonth('date', $this->month);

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
            DB::raw("'currency_exchange' as type"),
        ])
            ->whereYear('date', $this->year)
            ->whereMonth('date', $this->month);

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
            DB::raw("'expense' as type"),
        ])
            ->whereYear('date', $this->year)
            ->whereMonth('date', $this->month);

        $unionQuery = $repairPaymentQuery
            ->unionAll($cashboxTransferQuery)
            ->unionAll($currencyExchangeQuery)
            ->unionAll($expenseQuery);

        $results = DB::table(DB::raw("({$unionQuery->toSql()}) as sub"))
            ->mergeBindings($unionQuery->getQuery())
            ->orderBy('date', 'desc')
            ->get();

        $expenses = $results->map(function ($row) {
            if ($row->currency_id) {
                $currency = Currency::find($row->currency_id);
                $row->currency = $currency ? $currency->only(['id', 'code', 'name']) : null;
            } else {
                $row->currency = null;
            }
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
