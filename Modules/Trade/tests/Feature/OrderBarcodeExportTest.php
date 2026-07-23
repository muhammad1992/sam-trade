<?php

use Filament\Facades\Filament;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Cash\Models\Currency;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Export\BarcodeListExport;
use Modules\Trade\Livewire\OrderBarcodeApp;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\DevicePackage;
use Modules\Trade\Models\Good;

function exportCurrencies(): void
{
    foreach ([Currency::UZS_ID => 'UZS', Currency::USD_ID => 'USD'] as $id => $code) {
        if (! Currency::find($id)) {
            $currency = new Currency(['name' => $code, 'code' => $code]);
            $currency->id = $id;
            $currency->save();
        }
    }
}

beforeEach(function () {
    Filament::setCurrentPanel('trade');
    exportCurrencies();
    Excel::fake();
    Carbon::setTestNow('2026-07-23 10:05:00');
});

afterEach(function () {
    Carbon::setTestNow();
});

function exportGood(): Good
{
    return Good::create([
        'name' => 'Счётчик '.uniqid(),
        'sort_order' => 0,
        'cost' => 1000,
        'price' => 2000,
        'status' => true,
    ]);
}

it('exports the form barcodes to xlsx with their коробка', function () {
    $good = exportGood();
    $package = DevicePackage::create(['model_id' => $good->id, 'barcode' => 'C-BOX-1']);

    Device::create([
        'barcode' => '021260442772',
        'factory_number' => '021260442772',
        'model_id' => $good->id,
        'device_package_id' => $package->id,
        'status' => DeviceStatusEnum::InStock,
    ]);

    Livewire::test(OrderBarcodeApp::class)
        ->call('exportBarcodes', [
            ['item_name' => '1 Фазный MA110P', 'barcodes' => '021260442772, 021260442773'],
        ]);

    // Boshidagi nol saqlanadi (matn sifatida), qutisiz dona bo'sh ustun bilan chiqadi
    Excel::assertDownloaded(
        'order-barcodes_2026-07-23_10-05.xlsx',
        fn (BarcodeListExport $export): bool => $export->array() === [
            [1, '1 Фазный MA110P', '021260442772', 'C-BOX-1'],
            [2, '1 Фазный MA110P', '021260442773', ''],
        ],
    );
});

it('numbers rows continuously across several items', function () {
    Livewire::test(OrderBarcodeApp::class)
        ->call('exportBarcodes', [
            ['item_name' => 'Товар A', 'barcodes' => 'AAA1, AAA2'],
            ['item_name' => 'Товар B', 'barcodes' => 'BBB1'],
        ]);

    Excel::assertDownloaded(
        'order-barcodes_2026-07-23_10-05.xlsx',
        fn (BarcodeListExport $export): bool => $export->array() === [
            [1, 'Товар A', 'AAA1', ''],
            [2, 'Товар A', 'AAA2', ''],
            [3, 'Товар B', 'BBB1', ''],
        ],
    );
});

it('returns null and downloads nothing when there are no barcodes', function () {
    Livewire::test(OrderBarcodeApp::class)
        ->call('exportBarcodes', [['item_name' => 'Товар', 'barcodes' => '  ,  ']])
        ->assertReturned(null)
        ->assertNoFileDownloaded();
});

it('still resolves the коробка map for the barcode modal', function () {
    $good = exportGood();
    $package = DevicePackage::create(['model_id' => $good->id, 'barcode' => 'C-BOX-2']);

    Device::create([
        'barcode' => 'DEV-1',
        'factory_number' => 'DEV-1',
        'model_id' => $good->id,
        'device_package_id' => $package->id,
        'status' => DeviceStatusEnum::InStock,
    ]);

    Livewire::test(OrderBarcodeApp::class)
        ->call('barcodePackages', ['DEV-1', 'UNKNOWN'])
        ->assertReturned(['DEV-1' => 'C-BOX-2']);
});
