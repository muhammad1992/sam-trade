<?php

namespace Modules\Repair\Filament;

use Coolsam\Modules\Concerns\ModuleFilamentPlugin;
use Filament\Contracts\Plugin;
use Filament\Panel;

class RepairPlugin implements Plugin
{
    use ModuleFilamentPlugin;

    public function getModuleName(): string
    {
        return 'Repair';
    }

    public function getId(): string
    {
        return 'repair';
    }

    public function boot(Panel $panel): void
    {
        // TODO: Implement boot() method.
    }
}
