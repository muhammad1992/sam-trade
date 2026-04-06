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

    public ?int $receiptId = null;

    public function mount(?int $record = null): void
    {
        $this->receiptId = $record;

        FilamentView::registerRenderHook(
            name: PanelsRenderHook::HEAD_START,
            hook: fn () => Blade::render('@mingles'),
        );
    }

    public function getTitle(): string
    {
        return $this->receiptId ? 'Редактировать приход' : 'Партийный приход';
    }
}
