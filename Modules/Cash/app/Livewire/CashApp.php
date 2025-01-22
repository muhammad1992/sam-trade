<?php

namespace Modules\Cash\Livewire;

use Ijpatricio\Mingle\Concerns\InteractsWithMingles;
use Ijpatricio\Mingle\Contracts\HasMingles;
use Illuminate\Support\Facades\Validator;
use Livewire\Component;
use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\Currency;
use Modules\Cash\Models\Expense;
use Modules\Cash\Models\ExpenseCategory;
use Modules\Cash\Models\Income;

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
        $incomes = Income::query()
            ->whereYear('date', $this->year)
            ->whereMonth('date', $this->month)
            ->orderBy('date', 'desc')
            ->with([
                'currency:id,name',
            ])
            ->get()->toArray();

        return [
            'incomes' => $incomes,
        ];
    }

    public function loadExpenses()
    {
        $expenses = Expense::query()
            ->whereYear('date', $this->year)
            ->whereMonth('date', $this->month)
            ->orderBy('date', 'desc')
            ->with([
                'category:id,name',
                'currency:id,name',
            ])
            ->get()->toArray();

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
            'note' => 'required|string',
        ];

        $validator = Validator::make($data, $rules);

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors()
            ], 422);
        }

        $validated = $validator->validated();

        Income::create($validated);

        return [
            'incomes' => Income::all()->toArray(),
        ];
    }

    public function addExpense($data)
    {

        $rules = [
            'amount' => 'required',
            'currency_id' => 'required',
            'category_id' => 'required',
            'cashbox_id' => 'required',
            'date' => 'required',
            'note' => 'required|string',
        ];

        $validator = Validator::make($data, $rules);

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors()
            ], 422);
        }

        $validated = $validator->validated();

        Expense::create($validated);

        return [
            'expenses' => Expense::all()->toArray(),
        ];
    }
}
