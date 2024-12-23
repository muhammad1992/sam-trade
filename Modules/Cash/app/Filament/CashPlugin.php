<?php

namespace Modules\Cash\Filament;

use Coolsam\Modules\Concerns\ModuleFilamentPlugin;
use Filament\Contracts\Plugin;
use Filament\Panel;

class CashPlugin implements Plugin
{
    use ModuleFilamentPlugin;

    public function getModuleName(): string
    {
        return 'Cash';
    }

    public function getId(): string
    {
        return 'cash';
    }

    public function boot(Panel $panel): void
    {
        // TODO: Implement boot() method.
    }
}
