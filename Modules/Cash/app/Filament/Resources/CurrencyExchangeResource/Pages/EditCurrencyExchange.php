<?php

namespace Modules\Cash\Filament\Resources\CurrencyExchangeResource\Pages;

use App\Filament\Concerns\RedirectsToIndex;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;
use Modules\Cash\Filament\Resources\CurrencyExchangeResource;

class EditCurrencyExchange extends EditRecord
{
    use RedirectsToIndex;

    protected static string $resource = CurrencyExchangeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }
}
