<?php

use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Concerns\ToArray;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Trade\Export\BarcodeListExport;

it('writes barcodes as text so the leading zero survives in Excel', function () {
    Storage::fake('local');

    Excel::store(
        new BarcodeListExport([[1, '1 Фазный MA110P', '021260442772', 'C-BOX-1']]),
        'barcodes.xlsx',
        'local',
    );

    $sheets = Excel::toArray(new class implements ToArray
    {
        public function array(array $array): void {}
    }, 'barcodes.xlsx', 'local');

    // Asosiysi — "021260442772" raqamga aylanib, boshidagi nolni yo'qotmadi
    expect($sheets[0][0])->toBe(['№', 'Товар', 'Штрих-код', 'Коробка'])
        ->and($sheets[0][1][1])->toBe('1 Фазный MA110P')
        ->and($sheets[0][1][2])->toBe('021260442772')
        ->and($sheets[0][1][3])->toBe('C-BOX-1');
});
