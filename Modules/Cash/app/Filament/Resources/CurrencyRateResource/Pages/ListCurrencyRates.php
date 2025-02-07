<?php

namespace Modules\Cash\Filament\Resources\CurrencyRateResource\Pages;

use Modules\Cash\Filament\Resources\CurrencyRateResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListCurrencyRates extends ListRecords
{
    protected static string $resource = CurrencyRateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
