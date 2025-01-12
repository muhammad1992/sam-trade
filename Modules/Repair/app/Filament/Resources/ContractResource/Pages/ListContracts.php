<?php

namespace Modules\Repair\Filament\Resources\ContractResource\Pages;

use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Components\Tab;
use Illuminate\Database\Eloquent\Builder;
use Filament\Resources\Pages\ListRecords;
use Modules\Repair\Filament\Resources\ContractResource;

class ListContracts extends ListRecords
{
    protected static string $resource = ContractResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->createAnother(false)
                ->successRedirectUrl(ContractResource::getUrl()),

            Action::make('create2')
                ->label('Создать2')
                ->url(ContractResource::getUrl('create2')),
        ];
    }

    public function getTabs(): array
    {
        return [

            'Новый' => Tab::make()->query(fn ($query) => $query->whereHas('repair', fn(Builder $q) => $q->whereNull('repaired_at'))),

            'Отремонтировано' => Tab::make()
                ->modifyQueryUsing(fn(Builder $query): Builder => $query->whereHas('repair', fn(Builder $q) => $q->whereNotNull('result'))),

            'Сертифицированный' => Tab::make()
                ->modifyQueryUsing(fn(Builder $query): Builder => $query->whereHas('repair', fn(Builder $q) => $q->whereHas('usedParts'))),

            'Закрыто' => Tab::make()
                ->modifyQueryUsing(fn(Builder $query): Builder => $query->whereHas('repair', fn(Builder $q) => $q->whereNotNull('receipt_date'))),
        ];
    }
}
