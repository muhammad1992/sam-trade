<?php

namespace Modules\Cash\Filament\Resources\CashboxTransferResource\Pages;

use Filament\Resources\Pages\Page;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\Facades\Blade;
use Modules\Cash\Filament\Resources\CashboxTransferResource;

class ListCashboxTransfers extends Page
{
    protected static string $resource = CashboxTransferResource::class;

    protected static ?string $title = 'Переводы между кассами';

    protected ?string $heading = '';

    protected string $view = 'cash::filament.pages.cashbox-transfers';

    public function getBreadcrumbs(): array
    {
        return [
            'Касса',
            'Переводы между кассами',
        ];
    }

    public function mount(): void
    {
        abort_unless(CashboxTransferResource::canViewAny(), 403);

        FilamentView::registerRenderHook(
            name: PanelsRenderHook::HEAD_START,
            hook: fn (): string => Blade::render('@mingles'),
        );
    }
}
