<?php

namespace Modules\Repair\Filament\Resources\MustBeRemontResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Components\Tab;
use pxlrbt\FilamentExcel\Actions\Tables\ExportAction;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Database\Eloquent\Builder;
use Modules\Repair\Filament\Resources\MustBeRemontResource;
use pxlrbt\FilamentExcel\Exports\ExcelExport;
use pxlrbt\FilamentExcel\Columns\Column;

class ManageMustBeRemont extends ManageRecords
{
    protected static string $resource = MustBeRemontResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
//            ExportAction::make()->exports([
//                ExcelExport::make()->withColumns([
//                    Column::make('created_at'),
//                    Column::make('deleted_at'),
//                ]),
//            ])
        ];
    }

    public function getBreadcrumbs(): array
    {
        return [
            'Ремонт',
            'Ремонтируемые устройства'
        ];
    }

    public function getTabs(): array
    {
        return [

            'Новый' => Tab::make()->query(fn($query) => $query->whereNull('repaired_at')),

            'Отремонтировано' => Tab::make()
                ->modifyQueryUsing(fn(Builder $query): Builder => $query->whereNotNull('repaired_at')
                    ->whereNull('certified_at')),

            'Сертифицированный' => Tab::make()
                ->modifyQueryUsing(fn(Builder $query): Builder => $query->whereNotNull('certified_at')
                    ->whereNull('issued_at')),

            'Закрыто' => Tab::make()
                ->modifyQueryUsing(fn(Builder $query): Builder => $query->whereNotNull('issued_at')),
        ];
    }
}
