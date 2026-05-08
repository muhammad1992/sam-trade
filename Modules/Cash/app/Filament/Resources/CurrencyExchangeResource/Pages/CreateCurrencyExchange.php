<?php

namespace Modules\Cash\Filament\Resources\CurrencyExchangeResource\Pages;

use App\Filament\Concerns\RedirectsToIndex;
use Filament\Resources\Pages\CreateRecord;
use Modules\Cash\Filament\Resources\CurrencyExchangeResource;

class CreateCurrencyExchange extends CreateRecord
{
    use RedirectsToIndex;

    protected static string $resource = CurrencyExchangeResource::class;

    protected static bool $canCreateAnother = false;

    protected function getHeaderActions(): array
    {
        return [

        ];
    }
}
