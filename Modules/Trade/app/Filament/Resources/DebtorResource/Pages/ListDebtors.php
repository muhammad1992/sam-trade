<?php

namespace Modules\Trade\Filament\Resources\DebtorResource\Pages;

use Filament\Resources\Pages\Page;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\Facades\Blade;
use Modules\Trade\Filament\Resources\DebtorResource\DebtorResource;

class ListDebtors extends Page
{
    protected static string $resource = DebtorResource::class;

    protected static ?string $title = 'Должники';

    protected ?string $heading = '';

    protected string $view = 'trade::filament.pages.debtors';

    public function getBreadcrumbs(): array
    {
        return [];
    }

    public function mount(): void
    {
        abort_unless(DebtorResource::canViewAny(), 403);

        FilamentView::registerRenderHook(
            name: PanelsRenderHook::HEAD_START,
            hook: fn () => Blade::render('@mingles'),
        );
    }
}
