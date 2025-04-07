<?php

namespace Modules\Trade\Providers\Filament;

use App\Filament\Resources\UserResource;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use Filament\Enums\ThemeMode;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Pages;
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
use Modules\Repair\Filament\Pages\Settings;
use Modules\Repair\Filament\RepairPlugin;
use Modules\Repair\Filament\Resources\DeviceModelResource;
use Modules\Repair\Filament\Resources\DevicePartResource;
use Modules\Repair\Filament\Resources\DeviceTypeResource;
use Modules\Repair\Filament\Resources\ProvinceResource;
use Modules\Repair\Filament\Resources\RegionResource;
use Modules\Trade\Filament\TradePlugin;
use Outerweb\FilamentSettings\Filament\Plugins\FilamentSettingsPlugin;

class TradePanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->brandName('Торговля')
            ->id('trade')
            ->path('trade')
            ->colors([
                'primary' => Color::Indigo,
            ])
            ->defaultThemeMode(ThemeMode::Light)
//            ->darkMode(false)
            ->maxContentWidth(MaxWidth::Full)
            ->sidebarCollapsibleOnDesktop()
            ->discoverResources(in: app_path('Filament/Trade/Resources'), for: 'App\\Filament\\Trade\\Resources')
            ->discoverPages(in: app_path('Filament/Trade/Pages'), for: 'App\\Filament\\Trade\\Pages')
            ->discoverWidgets(in: app_path('Filament/Trade/Widgets'), for: 'App\\Filament\\Trade\\Widgets')
            ->pages([
                Pages\Dashboard::class,
            ])
            ->widgets([
                Widgets\AccountWidget::class,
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

                //repair modules
//                DevicePartResource::class,
//                DeviceTypeResource::class,
//                DeviceModelResource::class,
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
//                        Settings::class
                    ]),

                FilamentShieldPlugin::make(),
//                ModulesPlugin::make(),
                TradePlugin::make(),
                CashPlugin::make(),
                InventoryPlugin::make(),
            ])
            ->viteTheme('resources/css/filament/repair/theme.css');
    }
}
