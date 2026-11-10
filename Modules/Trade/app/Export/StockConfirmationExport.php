<?php

namespace Modules\Trade\Export;

use Illuminate\Database\Eloquent\Collection;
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
    /** @param StockConfirmation|Collection<int, StockConfirmation> $confirmations */
    public function __construct(private readonly StockConfirmation|Collection $confirmations) {}

    /** @return list<list<int|string>> */
    public function array(): array
    {
        $isBulk = $this->confirmations instanceof Collection;
        $confirmations = $isBulk ? $this->confirmations : new Collection([$this->confirmations]);
        $confirmations->loadMissing(['devices', 'creator']);
        $devices = $confirmations->flatMap(fn (StockConfirmation $confirmation): Collection => $confirmation->devices)->values();
        $rows = app(StockConfirmationDeviceRows::class)->forDevices($devices);
        $confirmationsById = $confirmations->keyBy('id');

        return array_map(static function (array $row, int $index) use ($isBulk, $devices, $confirmationsById): array {
            $confirmation = $confirmationsById->get($devices[$index]->stock_confirmation_id);
            $documentColumns = $isBulk ? [
                $confirmation->id,
                $confirmation->confirmed_at->format('d.m.Y H:i'),
                $confirmation->creator?->name ?? '—',
                $confirmation->cancelled_at === null ? 'Подтверждена' : 'Отменена',
            ] : [];

            return [
                $index + 1,
                ...$documentColumns,
                $row['barcode'],
                $row['factory_number'],
                $row['model'],
                $row['package'],
                $row['status'],
            ];
        }, $rows, array_keys($rows));
    }

    /** @return list<string> */
    public function headings(): array
    {
        $documentColumns = $this->confirmations instanceof Collection
            ? ['Инвентаризация №', 'Дата инвентаризации', 'Сотрудник', 'Статус инвентаризации']
            : [];

        return ['№', ...$documentColumns, 'Штрих-код', 'Заводской номер', 'Модель', 'Коробка', 'Статус'];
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
