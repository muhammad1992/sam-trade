<?php

return [
    App\Providers\AppServiceProvider::class,
    App\Providers\Filament\AdminPanelProvider::class,
    App\Providers\VoltServiceProvider::class,
    Modules\Repair\Providers\RepairPanelProvider::class,
    Modules\Trade\Providers\TradePanelProvider::class,
];
