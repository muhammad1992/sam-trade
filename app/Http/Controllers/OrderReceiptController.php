<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Modules\Trade\Models\Order;

class OrderReceiptController extends Controller
{
    public function show(Order $order): View
    {
        $order->load(['customer', 'items.item']);

        return view('orders.receipt', [
            'order' => $order,
        ]);
    }
}
