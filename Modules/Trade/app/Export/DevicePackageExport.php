<?php

namespace Modules\Trade\Export;

use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Modules\Trade\Models\DevicePackage;

class DevicePackageExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping
{
    public function query()
    {
        return DevicePackage::query()
            ->with(['good', 'devices'])
            ->withCount('devices')
            ->orderByDesc('created_at');
    }

    public function headings(): array
    {
        return [
            'ID',
            'Штрих-код',
            'Контейнер',
            'Товар',
            'Кол-во устройств',
            'Заметка',
            'Дата создания',
        ];
    }

    public function map($package): array
    {
        return [
            $package->id,
            $package->barcode,
            $package->container_number ?? '',
            $package->good?->name ?? '',
            $package->devices_count,
            $package->note ?? '',
            $package->created_at?->format('d.m.Y H:i'),
        ];
    }
}
