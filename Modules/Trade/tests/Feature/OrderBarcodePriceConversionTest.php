<?php

use Livewire\Livewire;
use Modules\Cash\Models\Currency;
use Modules\Cash\Models\CurrencyRate;
use Modules\Trade\Livewire\OrderBarcodeApp;

beforeEach(function () {
    foreach ([Currency::UZS_ID => 'UZS', Currency::USD_ID => 'USD'] as $id => $code) {
        if (! Currency::find($id)) {
            $currency = new Currency(['name' => $code, 'code' => $code]);
            $currency->id = $id;
            $currency->save();
        }
    }

    CurrencyRate::create([
        'currency_id' => Currency::USD_ID,
        'date' => '2026-06-22',
        'rate' => 12500,
    ]);
});

it('converts a usd item price into the order currency (uzs)', function () {
    Livewire::test(OrderBarcodeApp::class)
        ->call('convertPrice', 10.0, Currency::USD_ID, Currency::UZS_ID, '2026-06-22')
        ->assertReturned(125000.0);
});

it('keeps the price unchanged when item and order currency match', function () {
    Livewire::test(OrderBarcodeApp::class)
        ->call('convertPrice', 10.0, Currency::USD_ID, Currency::USD_ID, '2026-06-22')
        ->assertReturned(10.0);
});
