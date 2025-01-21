<?php

namespace Modules\Cash\Filament\Resources\CashboxesResource\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Modules\Cash\Filament\Resources\CashboxesResource;

class Editcashboxes extends EditRecord
{
    protected static string $resource = CashboxesResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
