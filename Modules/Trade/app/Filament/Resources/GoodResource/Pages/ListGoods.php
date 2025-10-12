<?php

namespace Modules\Trade\Filament\Resources\GoodResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ListRecords;
use Modules\Trade\Filament\Resources\GoodResource\GoodResource;
use pxlrbt\FilamentExcel\Actions\Pages\ExportAction;
use pxlrbt\FilamentExcel\Exports\ExcelExport;

class ListGoods extends ListRecords
{
    protected static string $resource = GoodResource::class;

    protected static ?string $title = 'Товары';

    protected function getHeaderActions(): array
    {
        return [
            ExportAction::make()->exports([
                ExcelExport::make('table')->fromTable(),
            ])->color('success'),
            CreateAction::make()
                ->modalHeading('Создать товар')
                ->modalSubmitActionLabel('Создать')
                ->modalCancelActionLabel('Отмена')
                ->createAnother(false),
        ];
    }

    protected function getTableActions(): array
    {
        return [
            EditAction::make()
                ->modalHeading('Редактировать товар')
                ->modalSubmitActionLabel('Сохранить')
                ->modalCancelActionLabel('Отмена'),
            DeleteAction::make(),
        ];
    }
}
