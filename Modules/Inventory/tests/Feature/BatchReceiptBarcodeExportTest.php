<?php

use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Cash\Models\Currency;
use Modules\Inventory\Livewire\BatchReceiptApp;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Export\BarcodeListExport;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\DevicePackage;
use Modules\Trade\Models\Good;

function receiptExportCurrencies(): void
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
    receiptExportCurrencies();
    Excel::fake();
    Carbon::setTestNow('2026-07-23 10:05:00');
});

afterEach(function () {
    Carbon::setTestNow();
});

it('exports the receipt barcodes to xlsx with their коробка', function () {
    $good = Good::create([
        'name' => '1 Фазный MA110P',
        'sort_order' => 0,
        'cost' => 1000,
        'price' => 2000,
        'status' => true,
    ]);
    $package = DevicePackage::create(['model_id' => $good->id, 'barcode' => 'C-BOX-9']);

    Device::create([
        'barcode' => '021260442772',
        'factory_number' => '021260442772',
        'model_id' => $good->id,
        'device_package_id' => $package->id,
        'status' => DeviceStatusEnum::InStock,
    ]);

    Livewire::test(BatchReceiptApp::class)
        ->call('exportBarcodes', [
            ['item_name' => $good->name, 'barcodes' => '021260442772, 021260442773'],
        ]);

    Excel::assertDownloaded(
        'receipt-barcodes_2026-07-23_10-05.xlsx',
        fn (BarcodeListExport $export): bool => $export->array() === [
            [1, '1 Фазный MA110P', '021260442772', 'C-BOX-9'],
            [2, '1 Фазный MA110P', '021260442773', ''],
        ],
    );
});

it('returns null and downloads nothing when there are no barcodes', function () {
    Livewire::test(BatchReceiptApp::class)
        ->call('exportBarcodes', [])
        ->assertReturned(null)
        ->assertNoFileDownloaded();
});
