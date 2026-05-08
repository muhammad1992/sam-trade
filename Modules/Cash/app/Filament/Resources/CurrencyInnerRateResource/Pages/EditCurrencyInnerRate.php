<?php

namespace Modules\Cash\Filament\Resources\CurrencyInnerRateResource\Pages;

use App\Filament\Concerns\RedirectsToIndex;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Modules\Cash\Filament\Resources\CurrencyInnerRateResource;

class EditCurrencyInnerRate extends EditRecord
{
    use RedirectsToIndex;

    protected static string $resource = CurrencyInnerRateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
