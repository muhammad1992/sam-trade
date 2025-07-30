<?php

namespace Modules\Cash\Filament\Resources\CurrencyInnerRateResource\Pages;

use Filament\Actions\DeleteAction;
use Modules\Cash\Filament\Resources\CurrencyInnerRateResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditCurrencyInnerRate extends EditRecord
{
    protected static string $resource = CurrencyInnerRateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
