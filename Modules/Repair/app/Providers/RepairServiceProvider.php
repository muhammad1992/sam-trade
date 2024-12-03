<?php

namespace Modules\Repair\Providers;

use Illuminate\Support\ServiceProvider;

class RepairServiceProvider extends ServiceProvider
{
    protected string $moduleName = 'Repair';

    protected string $moduleNameLower = 'repair';

    /**
     * Boot the application events.
     */
    public function boot(): void
    {
//        $this->registerCommands();
//        $this->registerCommandSchedules();
//        $this->registerTranslations();
//        $this->registerConfig();
//        $this->registerViews();
        $this->loadMigrationsFrom(module_path($this->moduleName, 'Database/migrations'));
    }

    /**
     * Register the service provider.
     */
    public function register(): void
    {
        $this->app->register(RepairPanelProvider::class);
    }

    /**
     * Get the services provided by the provider.
     */
    public function provides(): array
    {
        return [];
    }
}
