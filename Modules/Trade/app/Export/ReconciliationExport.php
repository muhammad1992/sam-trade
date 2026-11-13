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

class ReconciliationExport extends DefaultValueBinder implements FromArray, ShouldAutoSize, WithCustomValueBinder, WithHeadings, WithStyles
{
    public function __construct(private readonly array $report) {}

    public function headings(): array
    {
        return [
            ['Акт сверки взаиморасчётов'],
            ['Клиент', $this->report['customer']['name']],
            ['Период', $this->report['start'], $this->report['end']],
            ['№', 'Дата', 'Тип операции', 'Документ', 'Описание', 'Сумма', 'Баланс', 'Валюта'],
        ];
    }

    public function array(): array
    {
        $rows = collect($this->report['rows'])->map(fn (array $row, int $index): array => [
            $index + 1, $row['date'], $row['label'], $row['document'], $row['description'], $row['amount'], $row['balance'], $this->currencyLabel($row['currency_code']),
        ])->all();
        foreach ($this->report['summaries'] as $summary) {
            $code = $this->currencyLabel($summary['currency']['code']);
            $rows[] = ['', '', '', '', 'Сумма продаж', $summary['sales'], '', $code];
            $rows[] = ['', '', '', '', 'Сумма оплат', $summary['payments'], '', $code];
            $rows[] = ['', '', '', '', 'Сальдо на конец периода', '', $summary['closing'], $code];
            $rows[] = ['', '', '', '', 'Задолженность клиента перед нами', '', $summary['customer_debt'], $code];
            $rows[] = ['', '', '', '', 'Наша задолженность перед клиентом', '', $summary['our_debt'], $code];
        }

        return $rows;
    }

    private function currencyLabel(string $code): string
    {
        return strtoupper($code) === 'USD' ? '$' : $code;
    }

    public function styles(Worksheet $sheet): array
    {
        return ['E' => ['alignment' => ['wrapText' => true]]];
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
