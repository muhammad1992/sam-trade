<?php

namespace Modules\Cash\Filament\Resources\CurrencyRateResource\Pages;

use App\Filament\Concerns\RedirectsToIndex;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Modules\Cash\Filament\Resources\CurrencyRateResource;

class EditCurrencyRate extends EditRecord
{
    use RedirectsToIndex;

    protected static string $resource = CurrencyRateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
