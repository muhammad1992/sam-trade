<?php

namespace Modules\Cash\Filament\Resources\CurrencyRateResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Modules\Cash\Filament\Resources\CurrencyRateResource;
use Modules\Cash\Models\Currency;

class ListCurrencyRates extends ListRecords
{
    protected static string $resource = CurrencyRateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->mutateDataUsing(function (array $data): array {
                    $data['currency_id'] = Currency::USD_ID;

                    return $data;
                })->createAnother(false),
        ];
    }
}
