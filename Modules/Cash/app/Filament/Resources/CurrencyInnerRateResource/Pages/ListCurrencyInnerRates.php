<?php

namespace Modules\Cash\Filament\Resources\CurrencyInnerRateResource\Pages;

use Modules\Cash\Filament\Resources\CurrencyInnerRateResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListCurrencyInnerRates extends ListRecords
{
    protected static string $resource = CurrencyInnerRateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
