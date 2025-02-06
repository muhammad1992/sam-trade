<?php

namespace Modules\Repair\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use Filament\Widgets\Widget;

class AccountWidget extends Widget
{
    protected static ?int $sort = -3;

    protected static bool $isLazy = false;

    public static function canView(): bool
    {
        return !auth()->user()->hasRole('director');
    }

    /**
     * @var view-string
     */
    protected static string $view = 'filament-panels::widgets.account-widget';
}
