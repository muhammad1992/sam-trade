<?php

namespace Modules\Cash\Filament\Resources\CurrencyExchangeResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Modules\Cash\Filament\Resources\CurrencyExchangeResource;

class ListCurrencyExchanges extends ListRecords
{
    protected static string $resource = CurrencyExchangeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
