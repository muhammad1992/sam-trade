<?php

namespace Modules\Inventory\Filament\Resources\ReceiptResource\Pages;

use Filament\Resources\Pages\Page;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\Facades\Blade;
use Modules\Inventory\Filament\Resources\ReceiptResource;

class BatchReceipt extends Page
{
    protected static string $resource = ReceiptResource::class;

    protected string $view = 'inventory::filament.pages.batch-receipt';

    protected static ?string $title = 'Партийный приход';

    public function mount(): void
    {
        FilamentView::registerRenderHook(
            name: PanelsRenderHook::HEAD_START,
            hook: fn () => Blade::render('@mingles'),
        );
    }
}
