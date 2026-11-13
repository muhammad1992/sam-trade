<?php

namespace Modules\Trade\Export;

use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class DeviceExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping
{
    public function __construct(private readonly Builder $query) {}

    public function query(): Builder
    {
        return (clone $this->query)->with(['model', 'package']);
    }

    public function headings(): array
    {
        return [
            'ID',
            'Штрих-код',
            'Заводской номер',
            'Товар',
            'Коробка',
            'Контейнер',
            'Статус',
            'Дата создания',
        ];
    }

    public function map($device): array
    {
        return [
            $device->id,
            $device->barcode,
            $device->factory_number,
            $device->model?->name ?? '',
            $device->package?->barcode ?? '',
            $device->package?->container_number ?? '',
            $device->status->label(),
            $device->created_at?->format('d.m.Y H:i'),
        ];
    }
}
