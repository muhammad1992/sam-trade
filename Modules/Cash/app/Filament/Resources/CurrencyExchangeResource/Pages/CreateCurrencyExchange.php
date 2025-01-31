<?php

namespace Modules\Cash\Filament\Resources\CurrencyExchangeResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\Cash\Filament\Resources\CurrencyExchangeResource;

class CreateCurrencyExchange extends CreateRecord
{
    protected static string $resource = CurrencyExchangeResource::class;

    protected static bool $canCreateAnother = false;

    protected function getHeaderActions(): array
    {
        return [

        ];
    }
}
