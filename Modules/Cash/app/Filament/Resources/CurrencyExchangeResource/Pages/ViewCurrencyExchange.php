<?php

namespace Modules\Cash\Filament\Resources\CurrencyExchangeResource\Pages;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\ViewRecord;
use Modules\Cash\Filament\Resources\CurrencyExchangeResource;

class ViewCurrencyExchange extends ViewRecord
{
    protected static string $resource = CurrencyExchangeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
            EditAction::make(),
        ];
    }
}
