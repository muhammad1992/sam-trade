<?php

namespace Modules\Trade\Filament;

use Coolsam\Modules\Concerns\ModuleFilamentPlugin;
use Filament\Contracts\Plugin;
use Filament\Panel;

class TradePlugin implements Plugin
{
    use ModuleFilamentPlugin;

    public function getModuleName(): string
    {
        return 'Trade';
    }

    public function getId(): string
    {
        return 'trade';
    }

    public function boot(Panel $panel): void
    {
        // TODO: Implement boot() method.
    }
}
