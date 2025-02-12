<?php

namespace Modules\Repair\Filament\Resources\ContractResource\Pages;

use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;
use Modules\Repair\Enums\RepairStatusesEnum;
use Modules\Repair\Filament\Resources\ContractResource;
use pxlrbt\FilamentExcel\Actions\Pages\ExportAction;
use pxlrbt\FilamentExcel\Exports\ExcelExport;

class ListContracts extends ListRecords
{
    protected static string $resource = ContractResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ExportAction::make()->exports([
                ExcelExport::make('table')->fromTable(),
            ])->color('success'),

            CreateAction::make()
                ->createAnother(false)
                ->successRedirectUrl(ContractResource::getUrl()),

//            Action::make('create2')
//                ->label('Создать2')
//                ->url(ContractResource::getUrl('create2')),
        ];
    }

    public function getTabs(): array
    {
        return [

            'Новый' => Tab::make()->query(fn($query) => $query->whereHas('repair', fn(Builder $q) => $q->whereNull('issued_at')
                ->whereNull('repaired_at'))),

            'Отремонтировано' => Tab::make()
                ->modifyQueryUsing(fn(Builder $query): Builder => $query->whereHas('repair',
                    fn(Builder $q) => $q->whereNotNull('repaired_at')
                        ->whereNull('issued_at')
                        ->whereNull('certified_at')
                        ->where(function (Builder $query) {
                            $query->where('status', '!=', RepairStatusesEnum::UNFIXABLE)
                                ->orWhereNull('status');
                        })
                )),

            'Сертифицированный' => Tab::make()
                ->modifyQueryUsing(fn(Builder $query): Builder => $query->whereHas('repair',
                    fn(Builder $q) => $q->whereNotNull('certified_at')
                        ->whereNull('issued_at')
                        ->where(function (Builder $query) {
                            $query->where('status', '!=', RepairStatusesEnum::UNFIXABLE)
                                ->orWhereNull('status');
                        })
                )),

            'Возвраты' => Tab::make()
                ->modifyQueryUsing(fn(Builder $query): Builder => $query
                    ->whereHas('repair', fn(Builder $q) => $q->where('status', RepairStatusesEnum::UNFIXABLE)
                        ->whereNotNull('issued_at')
                    )),

            'Закрыто' => Tab::make()
                ->modifyQueryUsing(fn(Builder $query): Builder => $query->whereHas('repair',
                    fn(Builder $q) => $q->whereNotNull('issued_at')
                )),
        ];
    }
}
