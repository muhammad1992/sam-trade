<?php

namespace App\Export;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Modules\Repair\Models\Repair;

class RepairsExport implements FromCollection, WithHeadings, WithStyles, ShouldAutoSize
{

    public function collection()
    {
        return Repair::with(['province', 'region', 'device.model'])
            ->get()
            ->map(function ($repair) {
                return [
                    'date_receipt'   => $repair->receipt_date,
                    'province_name'  => $repair->province->name ?? 'N/A',
                    'region_name'    => $repair->region->name ?? 'N/A',
                    'factory_number' => $repair->factory_number,
                    'device_model'   => $repair->device->model->name ?? 'N/A',
                ];
            });
    }

    public function headings(): array
    {
        return [
            'Date Receipt',
            'Province Name',
            'Region Name',
            'Factory Number',
            'Device Model',
        ];
    }

    public function styles($sheet): array
    {
        $sheet->getStyle('A1:E1')->getFont()->setBold(true);

        return [
            'A' => ['width' => 30],
            'B' => ['width' => 30],
            'C' => ['width' => 30],
            'D' => ['width' => 30],
            'E' => ['width' => 30],
        ];
    }
}
