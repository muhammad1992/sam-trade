<?php

namespace Modules\Trade\Providers\Filament;

use App\Filament\Resources\ProvinceResource;
use App\Filament\Resources\RegionResource;
use App\Filament\Resources\RoleResource;
use App\Filament\Resources\UserResource;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use Filament\Enums\ThemeMode;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use HansenMakangiras\FilamentSleekTheme\FilamentSleekTheme;
use Illuminate\Contracts\View\View;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Modules\Cash\Filament\CashPlugin;
use Modules\Inventory\Filament\InventoryPlugin;
use Modules\Trade\Filament\TradePlugin;

class TradePanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->brandName('Торговля')
            ->id('trade')
            ->path('trade')
            ->databaseNotifications()
            ->colors([
                'primary' => Color::Indigo,
            ])
            ->defaultThemeMode(ThemeMode::Light)
//            ->darkMode(false)
            ->maxContentWidth(Width::Full)
            ->sidebarCollapsibleOnDesktop()
            ->discoverResources(in: app_path('Filament/Trade/Resources'), for: 'App\\Filament\\Trade\\Resources')
            ->discoverPages(in: app_path('Filament/Trade/Pages'), for: 'App\\Filament\\Trade\\Pages')
            ->discoverWidgets(in: app_path('Filament/Trade/Widgets'), for: 'App\\Filament\\Trade\\Widgets')
            ->pages([
                Dashboard::class,
            ])
            ->widgets([
                AccountWidget::class,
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
                RoleResource::class,
                ProvinceResource::class,
                RegionResource::class,

                // repair modules
                //                DevicePartResource::class,
                //                DeviceTypeResource::class,
                //                DeviceModelResource::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ])
            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn (): string => view('trade::filament.barcode-scan-assets')->render(),
            )
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): string => view('filament.sidebar-collapsed-class')->render(),
            )
            ->navigationGroups([
                NavigationGroup::make()
                    ->label('Финансы'),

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
                FilamentShieldPlugin::make(),
                FilamentSleekTheme::make()
                    ->primaryColor(Color::Blue)
                    ->grayColor(Color::Slate)
                    ->sidebarContrast()
//                    ->topbarContrast()
//                    ->compact()
//                    ->glass()
//                    ->oled()
//                    ->accentGlow()
                    ->radius('subtle'),
                //                ModulesPlugin::make(),
                TradePlugin::make(),
                CashPlugin::make(),
                InventoryPlugin::make(),
            ])
//            ->favicon(asset('favicon.svg')) //we already have this in the AppServiceProvider
            ->brandLogo(fn (): View => view('filament.brand-logo'))
            ->brandLogoHeight('2rem')
            ->spa()
            ->viteTheme('resources/css/filament/sleek-theme/theme.css');
    }
}
