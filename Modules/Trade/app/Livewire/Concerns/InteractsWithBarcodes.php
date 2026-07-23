<?php

namespace Modules\Trade\Livewire\Concerns;

use Maatwebsite\Excel\Facades\Excel;
use Modules\Trade\Export\BarcodeListExport;
use Modules\Trade\Models\Device;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Vue (Mingle) formalaridagi штрих-код ro'yxati bilan ishlash: коробка xaritasi va Excel eksport.
 */
trait InteractsWithBarcodes
{
    /**
     * Berilgan barcode'lar uchun "barcode => коробка barcode" xaritasini qaytaradi
     * (qutiga tegishli bo'lmasa null). Modal donalarni коробка bo'yicha guruhlaydi.
     *
     * @param  list<string>  $barcodes
     * @return array<string, ?string>
     */
    public function barcodePackages(array $barcodes): array
    {
        $barcodes = $this->normalizeBarcodes($barcodes);

        if ($barcodes === []) {
            return [];
        }

        return Device::query()
            ->with('package:id,barcode')
            ->whereIn('barcode', $barcodes)
            ->get()
            ->mapWithKeys(static fn (Device $device): array => [$device->barcode => $device->package?->barcode])
            ->all();
    }

    /**
     * Formadagi tovar qatorlarining штрих-код'larini xlsx faylga chiqaradi.
     * Bo'sh ro'yxatda null qaytaradi — frontend bu holatda ogohlantirish ko'rsatadi.
     *
     * @param  list<array{item_name?: ?string, barcodes?: ?string}>  $rows
     */
    public function exportBarcodes(array $rows): ?BinaryFileResponse
    {
        $lines = [];

        foreach ($rows as $row) {
            $itemName = trim((string) ($row['item_name'] ?? ''));

            foreach ($this->normalizeBarcodes(explode(',', (string) ($row['barcodes'] ?? ''))) as $barcode) {
                $lines[] = [$itemName, $barcode];
            }
        }

        if ($lines === []) {
            return null;
        }

        $packages = $this->barcodePackages(array_column($lines, 1));

        $data = [];
        foreach ($lines as $index => [$itemName, $barcode]) {
            $data[] = [$index + 1, $itemName, $barcode, $packages[$barcode] ?? ''];
        }

        return Excel::download(
            new BarcodeListExport($data),
            $this->barcodeExportFilePrefix().'_'.now()->format('Y-m-d_H-i').'.xlsx',
        );
    }

    /**
     * Yuklab olinadigan fayl nomining boshlanishi. Komponentlar o'zgartirishi mumkin.
     */
    protected function barcodeExportFilePrefix(): string
    {
        return 'barcodes';
    }

    /**
     * @param  list<mixed>  $barcodes
     * @return list<string>
     */
    private function normalizeBarcodes(array $barcodes): array
    {
        return array_values(array_filter(array_map(
            static fn ($barcode): string => trim((string) $barcode),
            $barcodes,
        )));
    }
}
