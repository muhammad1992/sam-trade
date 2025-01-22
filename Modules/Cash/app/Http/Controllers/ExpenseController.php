<?php

namespace Modules\Cash\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Cash\Models\Expense;

class ExpenseController extends Controller
{
    public function index()
    {
        return view('cash::index');
    }

    public function create()
    {
        return view('cash::create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'amount' => 'required',
            'currency_id' => 'required',
            'category_id' => 'required',
            'cashbox_id' => 'required',
            'date' => 'required',
            'note' => 'required|string',
        ]);

        $data = [
            'amount' => $validated['amount'],
            'currency_id' => $validated['currency_id']['id'],
            'category_id' => $validated['category_id']['id'],
            'cashbox_id' => $validated['cashbox_id'],
            'date' => $validated['date'],
            'note' => $validated['note'],
        ];

        Expense::create($data);

        return response()->json('Income created!');
    }

    public function show($id)
    {
        return view('cash::show');
    }

    public function edit($id)
    {
        return view('cash::edit');
    }

    public function update(Request $request, $id)
    {
        //
    }

    public function destroy($id)
    {
        //
    }
}
