<?php

namespace Modules\Inventory\Filament\Resources\WarehouseTransferResource\Pages;

use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Components\RenderHook;
use Filament\Schemas\Schema;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\Facades\Blade;
use Modules\Inventory\Filament\Resources\WarehouseTransferResource;
use Modules\Inventory\Livewire\WarehouseTransferApp;
use pxlrbt\FilamentExcel\Actions\ExportAction;
use pxlrbt\FilamentExcel\Exports\ExcelExport;

class ListWarehouseTransfers extends ListRecords
{
    public const OPEN_CREATE_DIALOG_EVENT = 'open-warehouse-transfer-dialog';

    protected static string $resource = WarehouseTransferResource::class;

    protected static ?string $title = 'Складские перевозки';

    public function mount(): void
    {
        parent::mount();

        FilamentView::registerRenderHook(
            name: PanelsRenderHook::HEAD_START,
            hook: fn (): string => Blade::render('@mingles'),
        );
    }

    #[Unexposed]
    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                $this->getTabsContentComponent(),
                RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_BEFORE),
                EmbeddedTable::make(),
                RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_AFTER),
                Livewire::make(WarehouseTransferApp::class)
                    ->visible(fn (): bool => static::getResource()::canCreate()),
            ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            ExportAction::make()->exports([
                ExcelExport::make('table')->fromTable(),
            ])->color('success'),
            Action::make('create')
                ->label('Создать перемещение')
                ->icon('heroicon-m-plus')
                ->visible(fn (): bool => static::getResource()::canCreate())
                ->alpineClickHandler("\$dispatch('".self::OPEN_CREATE_DIALOG_EVENT."')"),
        ];
    }
}
