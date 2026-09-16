<?php

namespace Modules\Mobile\Providers;

use Illuminate\Console\Scheduling\Schedule;
use Modules\Mobile\Console\PruneSaveRequestAttempts;
use Nwidart\Modules\Support\ModuleServiceProvider;

class MobileServiceProvider extends ModuleServiceProvider
{
    /**
     * The name of the module.
     */
    protected string $name = 'Mobile';

    /**
     * The lowercase version of the module name.
     */
    protected string $nameLower = 'mobile';

    /**
     * Command classes to register.
     *
     * @var string[]
     */
    protected array $commands = [PruneSaveRequestAttempts::class];

    /**
     * Provider classes to register.
     *
     * @var string[]
     */
    protected array $providers = [
        EventServiceProvider::class,
        RouteServiceProvider::class,
    ];

    protected function configureSchedules(Schedule $schedule): void
    {
        $schedule->command(PruneSaveRequestAttempts::class)
            ->dailyAt('02:00')
            ->timezone('Asia/Tashkent')
            ->withoutOverlapping();
    }
}
