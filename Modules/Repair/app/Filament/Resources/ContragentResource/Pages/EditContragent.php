<?php

namespace Modules\Repair\Filament\Resources\ContragentResource\Pages;

use App\Filament\Concerns\RedirectsToIndex;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Modules\Repair\Filament\Resources\ContragentResource;

class EditContragent extends EditRecord
{
    use RedirectsToIndex;

    protected static string $resource = ContragentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
