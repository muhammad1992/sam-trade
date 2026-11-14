<?php

namespace App\Filament\Concerns;

use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\Facades\Blade;
use UnitEnum;

/**
 * Filament resource page that renders a Mingle (Vue + PrimeVue) list app from `resources/js/shared/listPage`.
 *
 * The Vue app opens this page's Filament actions through `$wire.$parent.mountAction()`
 * and reloads its rows when the page dispatches {@see self::RECORDS_CHANGED_EVENT}.
 */
trait RendersMingleApp
{
    public const RECORDS_CHANGED_EVENT = 'list-page-records-changed';

    protected function bootMingleApp(): void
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
        $group = static::getResource()::getNavigationGroup();

        return array_values(array_filter([
            $group instanceof UnitEnum ? $group->name : $group,
            $this->getTitle(),
        ]));
    }

    protected function notifyRecordsChanged(): void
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
