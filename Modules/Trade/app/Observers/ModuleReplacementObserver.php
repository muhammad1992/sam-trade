<?php

namespace Modules\Trade\Observers;

use Modules\Inventory\Actions\CalculateWarehouseBalanceFromDate;
use Modules\Trade\Models\ModuleReplacement;
use Modules\Trade\Services\ModuleReplacementService;

class ModuleReplacementObserver
{
    public function __construct(private readonly ModuleReplacementService $service) {}

    public function deleting(ModuleReplacement $replacement): void
    {
        $this->service->revert($replacement);
    }

    public function deleted(ModuleReplacement $replacement): void
    {
        CalculateWarehouseBalanceFromDate::run($replacement->date->format('Y-m-d'));
    }

    public function restored(ModuleReplacement $replacement): void
    {
        $this->service->apply($replacement);
        CalculateWarehouseBalanceFromDate::run($replacement->date->format('Y-m-d'));
    }
}
