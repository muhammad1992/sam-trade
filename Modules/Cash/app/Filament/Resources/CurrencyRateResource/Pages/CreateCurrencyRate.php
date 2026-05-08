<?php

namespace Modules\Cash\Filament\Resources\CurrencyRateResource\Pages;

use App\Filament\Concerns\RedirectsToIndex;
use Filament\Resources\Pages\CreateRecord;
use Modules\Cash\Filament\Resources\CurrencyRateResource;

class CreateCurrencyRate extends CreateRecord
{
    use RedirectsToIndex;

    protected static string $resource = CurrencyRateResource::class;
}
