<?php

namespace Modules\Cash\Filament\Resources\CashboxesResource\Pages;

use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\Livewire;
use Filament\Support\Enums\Width;
use Modules\Cash\Filament\Resources\CashboxCategories\CashboxCategoryResource;
use Modules\Cash\Filament\Resources\CashboxCategories\Pages\ManageCashboxCategories;
use Modules\Cash\Filament\Resources\CashboxesResource;
use pxlrbt\FilamentExcel\Actions\Pages\ExportAction;
use pxlrbt\FilamentExcel\Exports\ExcelExport;

class ManageCashboxes extends ManageRecords
{
    protected static string $resource = CashboxesResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('categories')
                ->label('Категории')
                ->icon('heroicon-o-rectangle-stack')
                ->color('info')
                ->authorize(fn (): bool => CashboxCategoryResource::canViewAny())
                ->modalHeading('Категории касс')
                ->modalWidth(Width::FiveExtraLarge)
                ->modalSubmitAction(false)
                ->formWrapper(false)
                ->modalCancelActionLabel('Закрыть')
                ->schema([
                    Livewire::make(ManageCashboxCategories::class, ['inModal' => true])
                        ->key('cashbox-categories'),
                ]),
            ExportAction::make()->exports([
                ExcelExport::make('table')->fromTable(),
            ])->color('success'),
            CreateAction::make()->createAnother(false),
        ];
    }
}
