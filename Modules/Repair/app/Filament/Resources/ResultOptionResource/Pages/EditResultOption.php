<?php

namespace Modules\Repair\Filament\Resources\ResultOptionResource\Pages;

use App\Filament\Concerns\RedirectsToIndex;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Modules\Repair\Filament\Resources\ResultOptionResource;

class EditResultOption extends EditRecord
{
    use RedirectsToIndex;

    protected static string $resource = ResultOptionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
