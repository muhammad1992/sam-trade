<?php

namespace Modules\Cash\Filament\Resources\CurrencyInnerRateResource\Pages;

use Filament\Actions\CreateAction;
use Modules\Cash\Filament\Resources\CurrencyInnerRateResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Modules\Cash\Models\Currency;

class ListCurrencyInnerRates extends ListRecords
{
    protected static string $resource = CurrencyInnerRateResource::class;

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
