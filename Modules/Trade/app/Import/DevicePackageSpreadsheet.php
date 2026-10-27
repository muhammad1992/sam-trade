<?php

namespace Modules\Trade\Import;

use Generator;
use League\Csv\Info;
use League\Csv\Reader as CsvDelimiterReader;
use OpenSpout\Reader\CSV\Options as CsvOptions;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use RuntimeException;

class DevicePackageSpreadsheet
{
    /** @return Generator<int, array<int, mixed>> */
    public function rows(string $filePath): Generator
    {
        $reader = match (strtolower(pathinfo($filePath, PATHINFO_EXTENSION))) {
            'xlsx' => new XlsxReader,
            'csv', 'txt' => new CsvReader($this->csvOptions($filePath)),
            default => throw new RuntimeException('Неподдерживаемый формат файла. Используйте XLSX или CSV.'),
        };
        $reader->open($filePath);

        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    yield $row->toArray();
                }
            }
        } finally {
            $reader->close();
        }
    }

    private function csvOptions(string $filePath): CsvOptions
    {
        $stats = Info::getDelimiterStats(CsvDelimiterReader::from($filePath), [',', ';', "\t", '|'], 10);
        arsort($stats);

        $options = new CsvOptions;
        $options->FIELD_DELIMITER = array_key_first($stats) ?? ',';

        return $options;
    }
}
