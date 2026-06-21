<?php

namespace App\Providers;

use App\Enums\RolesEnum;
use App\Models\User;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->registerAllModuleMigrations();

        Gate::define('viewPulse', function (User $user) {
            return $user->hasAnyRole([RolesEnum::ADMIN->value, RolesEnum::DIRECTOR->value]);
        });

        FilamentView::registerRenderHook(
            PanelsRenderHook::HEAD_END,
            fn (): View => view('filament.favicon')
        );
    }

    /**
     * Barcha modul migratsiyalarini global ro'yxatga olish.
     *
     * O'chirilgan modullar (masalan Repair) provayderlari yuklanmaydi, ammo
     * ularning jadvallari (devices, repairs, ...) boshqa modullarga kerak.
     * Laravel migratsiyalarni nom bo'yicha dedup qilib global tartibda
     * saralaydi — shuning uchun bu yoqilgan modullar bilan to'qnashmaydi va
     * `migrate:fresh` deterministik hamda to'liq bo'ladi.
     */
    private function registerAllModuleMigrations(): void
    {
        $paths = glob(base_path('Modules/*/database/migrations'));

        if ($paths !== false && $paths !== []) {
            $this->loadMigrationsFrom($paths);
        }
    }
}
