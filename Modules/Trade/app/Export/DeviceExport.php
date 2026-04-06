<?php

namespace Modules\Trade\Export;

use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Modules\Trade\Models\Device;

class DeviceExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping
{
    public function query()
    {
        return Device::query()
            ->with(['model', 'package'])
            ->orderByDesc('created_at');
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
