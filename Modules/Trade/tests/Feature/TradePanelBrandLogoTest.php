<?php

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Contracts\Support\Htmlable;
use Modules\Trade\Filament\Pages\DeviceLookup;

require_once __DIR__.'/../../../Mobile/tests/Feature/Helpers.php';

beforeEach(function (): void {
    mobileCurrency();
    Filament::setCurrentPanel('trade');
    $this->actingAs(User::factory()->create());
    $this->withoutVite();
});

it('renders the brand logo as inline vector markup instead of the raster image', function (): void {
    $this->get(DeviceLookup::getUrl(panel: 'trade'))
        ->assertSuccessful()
        ->assertSeeInOrder(['class="fi-logo"', 'viewBox="0 0 612 439"', 'fill="currentColor"', 'SAM ELEKTRO', 'HISOBLAGICH'], false)
        ->assertDontSee('images/logo.svg');
});

it('exposes the persisted sidebar state as a root class before the first paint', function (): void {
    $this->get(DeviceLookup::getUrl(panel: 'trade'))
        ->assertSuccessful()
        ->assertSeeInOrder(["classList.toggle('sidebar-collapsed'", "localStorage.getItem('filament:sidebar:desktop_open')", '</head>'], false);
});

it('configures the trade panel brand logo as inline markup sized for the topbar', function (): void {
    $panel = Filament::getPanel('trade');

    expect($panel->getBrandLogo())->toBeInstanceOf(Htmlable::class)
        ->and($panel->getBrandLogoHeight())->toBe('2rem');
});
