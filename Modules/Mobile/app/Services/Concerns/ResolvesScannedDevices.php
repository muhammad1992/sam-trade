<?php

namespace Modules\Mobile\Services\Concerns;

use Illuminate\Support\Collection;
use Modules\Trade\Models\Device;

trait ResolvesScannedDevices
{
    /**
     * items/rows ichidagi barcha barcode'larni (takrorsiz) yig'ish.
     *
     * @param  list<array{barcodes?: list<string>}>  $lines
     * @return list<string>
     */
    protected function collectBarcodes(array $lines): array
    {
        $barcodes = [];

        foreach ($lines as $line) {
            foreach ($line['barcodes'] ?? [] as $barcode) {
                $barcode = trim((string) $barcode);
                if ($barcode !== '') {
                    $barcodes[] = $barcode;
                }
            }
        }

        return array_values(array_unique($barcodes));
    }

    /**
     * Mavjud Device yozuvlarini barcode bo'yicha yuklash (kalit — barcode).
     *
     * `lockForUpdate()` — qatorlarni transaksiya oxirigacha qulflaydi, shunda
     * ikki parallel so'rov bitta qurilmani bir vaqtda band/sotib bo'lmaydi.
     * FAQAT ochiq transaksiya ichida chaqirilishi kerak.
     *
     * @param  list<array{barcodes?: list<string>}>  $lines
     * @return Collection<string, Device>
     */
    protected function loadDevicesByBarcode(array $lines): Collection
    {
        $barcodes = $this->collectBarcodes($lines);

        if ($barcodes === []) {
            return collect();
        }

        return Device::query()->whereIn('barcode', $barcodes)->orderBy('id')->lockForUpdate()->get()->keyBy('barcode');
    }
}
