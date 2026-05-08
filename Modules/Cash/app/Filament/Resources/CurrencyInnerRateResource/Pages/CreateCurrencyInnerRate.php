<?php

namespace Modules\Cash\Filament\Resources\CurrencyInnerRateResource\Pages;

use App\Filament\Concerns\RedirectsToIndex;
use Filament\Resources\Pages\CreateRecord;
use Modules\Cash\Filament\Resources\CurrencyInnerRateResource;

class CreateCurrencyInnerRate extends CreateRecord
{
    use RedirectsToIndex;

    protected static string $resource = CurrencyInnerRateResource::class;
}
