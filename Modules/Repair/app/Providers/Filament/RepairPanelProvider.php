<?php

namespace Modules\Repair\Providers\Filament;

use App\Filament\Resources\ProvinceResource;
use App\Filament\Resources\RegionResource;
use App\Filament\Resources\UserResource;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use Filament\Enums\ThemeMode;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\MaxWidth;
use Filament\Widgets;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Modules\Cash\Filament\CashPlugin;
use Modules\Inventory\Filament\InventoryPlugin;
use Modules\Repair\Filament\Pages\Dashboard;
use Modules\Repair\Filament\Pages\Settings;
use Modules\Repair\Filament\RepairPlugin;
use Outerweb\FilamentSettings\Filament\Plugins\FilamentSettingsPlugin;

class RepairPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->brandName('Ремонт')
            ->id('repair')
            ->path('repair')
            ->colors([
                'primary' => Color::Amber,
            ])
            ->defaultThemeMode(ThemeMode::Light)
//            ->darkMode(false)
            ->maxContentWidth(MaxWidth::Full)
            ->sidebarCollapsibleOnDesktop()
            ->discoverResources(in: app_path('Filament/Repair/Resources'), for: 'App\\Filament\\Repair\\Resources')
            ->discoverPages(in: app_path('Filament/Repair/Pages'), for: 'App\\Filament\\Repair\\Pages')
            ->discoverWidgets(in: app_path('Filament/Repair/Widgets'), for: 'App\\Filament\\Repair\\Widgets')
            ->pages([
                Dashboard::class,
            ])
            ->widgets([
//                Widgets\AccountWidget::class,
//                Widgets\FilamentInfoWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->resources([
                UserResource::class,
                ProvinceResource::class,
                RegionResource::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ])
            ->navigationGroups([
                NavigationGroup::make()
                    ->label('Склад')
                    ->icon('gmdi-warehouse-tt'),

                NavigationGroup::make()
                    ->label('Ремонт')
                    ->icon('heroicon-o-wrench-screwdriver'),

                NavigationGroup::make()
                    ->label('Сертификат')
                    ->icon('heroicon-o-document-check'),

                NavigationGroup::make()
                    ->label('Касса')
                    ->icon('phosphor-cash-register-light')
                    ->collapsed(),

                NavigationGroup::make()
                    ->label('Данные')
                    ->icon('heroicon-o-list-bullet')
                    ->collapsed(),

                NavigationGroup::make()
                    ->label('Управление пользователями')
                    ->icon('heroicon-o-users')
                    ->collapsed(),
//                NavigationGroup::make()
//                    ->label('Настройки')
//                    ->icon('heroicon-o-cog-6-tooth')
//                    ->collapsed(),
            ])
            ->plugins([
                FilamentSettingsPlugin::make()
                    ->pages([
                        Settings::class
                    ]),

                FilamentShieldPlugin::make(),
//                ModulesPlugin::make(),
                RepairPlugin::make(),
                CashPlugin::make(),
                InventoryPlugin::make(),
            ])
            ->viteTheme('resources/css/filament/repair/theme.css');
    }
}
