<?php

use Filament\View\PanelsRenderHook;

return [

    /*
    |--------------------------------------------------------------------------
    | Auto-register on every panel
    |--------------------------------------------------------------------------
    |
    | When true, PanelLauncherPlugin is attached via Panel::configureUsing so
    | every Filament panel gets the waffle without editing each provider.
    |
    */
    'auto_register' => false,

    /*
    |--------------------------------------------------------------------------
    | Exclude panel IDs
    |--------------------------------------------------------------------------
    */
    'exclude' => [
        // 'admin',
    ],

    /*
    |--------------------------------------------------------------------------
    | Icon overrides (panel id => Heroicon / path / URL / Htmlable)
    |--------------------------------------------------------------------------
    */
    'icons' => [
        // 'admin' => 'heroicon-o-cog-6-tooth',
        // 'hr' => 'images/panels/hr.svg',
    ],

    /*
    |--------------------------------------------------------------------------
    | Accent overrides (panel id => Filament Color array, hex, or CSS color)
    |--------------------------------------------------------------------------
    |
    | Used to tint Heroicon tiles and for the current-panel ring. Image/Html
    | icons keep their own colors.
    |
    */
    'accents' => [
        // 'admin' => '#f59e0b',
    ],

    /*
    |--------------------------------------------------------------------------
    | Label overrides (panel id => string)
    |--------------------------------------------------------------------------
    */
    'labels' => [
        // 'admin' => 'Admin',
    ],

    /*
    |--------------------------------------------------------------------------
    | Explicit sort order (panel ids). Unlisted panels keep registry order after.
    |--------------------------------------------------------------------------
    */
    'sort' => [
        // 'hr', 'admin',
    ],

    /*
    |--------------------------------------------------------------------------
    | Render hook for the waffle trigger
    |--------------------------------------------------------------------------
    |
    | TOPBAR_START is required for mobile: Filament hides fi-topbar-start
    | (logo + TOPBAR_LOGO_*) below the lg breakpoint.
    |
    */
    'render_hook' => PanelsRenderHook::TOPBAR_START,

    /*
    |--------------------------------------------------------------------------
    | Launcher backdrop (light / dark)
    |--------------------------------------------------------------------------
    |
    | URL, site-relative path, asset path, or null to use the packaged SVG.
    | Examples: 'images/apps-bg.svg', '/storage/launcher.png', full https URL.
    |
    */
    'background' => null,
    'background_dark' => null,

];
