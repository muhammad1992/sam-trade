<?php

namespace Modules\Repair\Filament\Widgets;

use Filament\Widgets\Widget;

class InfoWithChartWidget extends Widget
{
    protected static ?string $heading = 'Dashboard Ma\'lumotlari';

    protected static ?int $sort = 2;

    protected static string $view = 'repair::filament.widgets.info-with-chart-widget';

    public static function canView(): bool
    {
        return auth()->user()->hasRole('director');
    }

    public function getData(): array
    {
        return [
            'total_income' => 35000000,
            'total_expense' => 35000000,
            'remaining_balance' => 35000000,
            'orders_to_process' => 200,
            'orders_processed' => 200,
        ];
    }
}
