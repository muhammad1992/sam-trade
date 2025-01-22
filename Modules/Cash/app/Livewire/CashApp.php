<?php

namespace Modules\Cash\Livewire;

use Ijpatricio\Mingle\Concerns\InteractsWithMingles;
use Ijpatricio\Mingle\Contracts\HasMingles;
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
        $cashboxes = Cashbox::all();
        $categories = ExpenseCategory::all();
        $currencies = Currency::all();

        return [
            'cashboxes' => $cashboxes,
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

        $incomes = Income::query()
            ->whereYear('date', $year)
            ->whereMonth('date', $month)
            ->orderBy('date', 'desc')
            ->get()->toArray();

        $expenses = Expense::query()
            ->whereYear('date', $year)
            ->whereMonth('date', $month)
            ->orderBy('date', 'desc')
            ->get()->toArray();

        return [
            'incomes' => $incomes,
            'expenses' => $expenses,
        ];
    }

    public function doubleIt($amount)
    {
        return $amount * 2;
    }
}
