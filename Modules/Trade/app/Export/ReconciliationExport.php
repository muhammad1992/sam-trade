<?php

namespace Modules\Trade\Export;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

class ReconciliationExport extends DefaultValueBinder implements FromArray, ShouldAutoSize, WithCustomValueBinder, WithHeadings
{
    public function __construct(private readonly array $report) {}

    public function headings(): array
    {
        return [
            ['Акт сверки взаиморасчётов'],
            ['Клиент', $this->report['customer']['name']],
            ['Период', $this->report['start'], $this->report['end']],
            ['Валюта', $this->report['currency']['code']],
            ['№', 'Дата', 'Тип операции', 'Документ', 'Описание', 'Сумма', 'Баланс'],
        ];
    }

    public function array(): array
    {
        $rows = collect($this->report['rows'])->map(fn (array $row, int $index): array => [
            $index + 1, $row['date'], $row['label'], $row['document'], $row['description'], $row['amount'], $row['balance'],
        ])->all();
        $summary = $this->report['summary'];
        $rows[] = ['', '', '', '', 'Дебет за период', $summary['debit']];
        $rows[] = ['', '', '', '', 'Кредит за период', $summary['credit']];
        $rows[] = ['', '', '', '', 'Сальдо на конец периода', '', $summary['closing']];
        $rows[] = ['', '', '', '', 'Задолженность клиента перед нами', '', $summary['customer_debt']];
        $rows[] = ['', '', '', '', 'Наша задолженность перед клиентом', '', $summary['our_debt']];

        return $rows;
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
