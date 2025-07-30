<?php

namespace Modules\Cash\Filament\Resources\CurrencyRateResource\Pages;

use Filament\Actions\DeleteAction;
use Modules\Cash\Filament\Resources\CurrencyRateResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditCurrencyRate extends EditRecord
{
    protected static string $resource = CurrencyRateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
