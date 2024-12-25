<?php

namespace Modules\Repair\Filament\Resources\ContractResource\Pages;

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
            CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        return [
            'new' => Tab::make()
                ->modifyQueryUsing(fn(Builder $query): Builder => $query->whereHas('repair', fn(Builder $q) => $q->whereNull('result'))),

            'repaired' => Tab::make()
                ->modifyQueryUsing(fn(Builder $query): Builder => $query->whereHas('repair', fn(Builder $q) => $q->whereNotNull('result'))),

            'certificated' => Tab::make()
                ->modifyQueryUsing(fn(Builder $query): Builder => $query->whereHas('repair', fn(Builder $q) => $q->whereHas('usedParts'))),

            'closed' => Tab::make()
                ->modifyQueryUsing(fn(Builder $query): Builder => $query->whereHas('repair', fn(Builder $q) => $q->whereNotNull('receipt_date'))),
        ];
    }
}
