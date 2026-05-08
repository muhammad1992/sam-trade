<?php

namespace Modules\Repair\Filament\Resources\DeviceResource\Pages;

use App\Filament\Concerns\RedirectsToIndex;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Modules\Repair\Filament\Resources\DeviceResource;

class EditDevice extends EditRecord
{
    use RedirectsToIndex;

    protected static string $resource = DeviceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
