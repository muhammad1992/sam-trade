<?php

namespace Modules\Trade\Export;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Vue formadagi (приход / заказ) штрих-код ro'yxatini Excel faylga chiqaradi.
 */
class BarcodeListExport extends DefaultValueBinder implements FromArray, ShouldAutoSize, WithCustomValueBinder, WithHeadings, WithStyles
{
    /**
     * @param  list<array{0: int, 1: string, 2: string, 3: string}>  $rows
     */
    public function __construct(private readonly array $rows) {}

    /**
     * @return list<array{0: int, 1: string, 2: string, 3: string}>
     */
    public function array(): array
    {
        return $this->rows;
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return ['№', 'Товар', 'Штрих-код', 'Коробка'];
    }

    /**
     * @return array<mixed>
     */
    public function styles(Worksheet $sheet): array
    {
        $sheet->getStyle('A1:D1')->getFont()->setBold(true);

        return [];
    }

    /**
     * Штрих-код'lar boshidagi nolni yo'qotmasligi uchun matn sifatida yoziladi
     * (aks holda "021260442772" Excelda 21260442772 bo'lib qoladi).
     */
    public function bindValue(Cell $cell, $value): bool
    {
        if (is_string($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }
}
