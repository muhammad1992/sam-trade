<?php

namespace Modules\Inventory\Filament\Concerns;

use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\Facades\Blade;

/**
 * Filament resource page that renders a Mingle (Vue + PrimeVue) inventory app.
 *
 * The Vue app opens this page's Filament actions through `$wire.$parent.mountAction()`
 * and reloads its rows when the page dispatches {@see self::RECORDS_CHANGED_EVENT}.
 */
trait RendersInventoryApp
{
    public const RECORDS_CHANGED_EVENT = 'inventory-records-changed';

    protected function bootInventoryApp(): void
    {
        abort_unless(static::getResource()::canViewAny(), 403);

        FilamentView::registerRenderHook(
            name: PanelsRenderHook::HEAD_START,
            hook: fn (): string => Blade::render('@mingles'),
        );
    }

    /**
     * @return array<int, string>
     */
    public function getBreadcrumbs(): array
    {
        return ['Склад', $this->getTitle()];
    }

    protected function notifyInventoryChanged(): void
    {
        $this->dispatch(self::RECORDS_CHANGED_EVENT);
    }

    protected static function queryInteger(string $key): ?int
    {
        $value = request()->integer($key);

        return $value > 0 ? $value : null;
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return list<int>
     */
    protected static function argumentIds(array $arguments): array
    {
        return collect($arguments['ids'] ?? [])
            ->filter(fn (mixed $id): bool => is_numeric($id))
            ->map(fn (mixed $id): int => (int) $id)
            ->unique()
            ->values()
            ->all();
    }
}
