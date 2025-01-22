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

    public function component(): string
    {
        return 'Modules/Cash/resources/js/CashApp/index.js';
    }

    public function mingleData(): array
    {
        $incomes = Income::all();
        $expenses = Expense::all();
        $cashboxes = Cashbox::all();
        $categories = ExpenseCategory::all();
        $currencies = Currency::all();

        return [
            'incomes' => $incomes,
            'expenses' => $expenses,
            'cashboxes' => $cashboxes,
            'currencies' => $currencies,
            'categories' => $categories,
            'cashbox_id' => $this->cashbox_id,
        ];
    }

    public function doubleIt($amount)
    {
        return $amount * 2;
    }
}
