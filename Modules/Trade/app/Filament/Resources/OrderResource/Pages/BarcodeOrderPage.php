<?php

namespace Modules\Trade\Filament\Resources\OrderResource\Pages;

use Filament\Resources\Pages\Page;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\Facades\Blade;
use Modules\Trade\Filament\Resources\OrderResource\OrderResource;

class BarcodeOrderPage extends Page
{
    protected static string $resource = OrderResource::class;

    protected string $view = 'trade::filament.pages.barcode-order';

    protected static ?string $title = 'Заказ со штрих-кодами';

    public ?int $orderId = null;

    public ?int $copyFromOrderId = null;

    public function mount(?int $record = null): void
    {
        $this->orderId = $record;
        $this->copyFromOrderId = $record === null && request()->integer('copy') > 0 ? request()->integer('copy') : null;

        FilamentView::registerRenderHook(
            name: PanelsRenderHook::HEAD_START,
            hook: fn () => Blade::render('@mingles'),
        );
    }
}
