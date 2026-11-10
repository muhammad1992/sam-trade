<?php

namespace Modules\Trade\Export;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\DefaultValueBinder;
use Modules\Trade\Models\StockConfirmation;
use Modules\Trade\Services\StockConfirmationDeviceRows;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class StockConfirmationExport extends DefaultValueBinder implements FromArray, ShouldAutoSize, WithCustomValueBinder, WithHeadings, WithStyles
{
    public function __construct(private readonly StockConfirmation $confirmation) {}

    /** @return list<array{int, string, string, string, string, string}> */
    public function array(): array
    {
        $rows = app(StockConfirmationDeviceRows::class)->handle($this->confirmation);

        return array_map(static fn (array $row, int $index): array => [
            $index + 1,
            $row['barcode'],
            $row['factory_number'],
            $row['model'],
            $row['package'],
            $row['status'],
        ], $rows, array_keys($rows));
    }

    /** @return list<string> */
    public function headings(): array
    {
        return ['№', 'Штрих-код', 'Заводской номер', 'Модель', 'Коробка', 'Статус'];
    }

    /** @return array<int, array<string, mixed>> */
    public function styles(Worksheet $sheet): array
    {
        $sheet->freezePane('A2');
        $sheet->setAutoFilter($sheet->calculateWorksheetDimension());

        return [1 => ['font' => ['bold' => true]]];
    }

    public function bindValue(Cell $cell, $value): bool
    {
        if (is_string($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }
}
