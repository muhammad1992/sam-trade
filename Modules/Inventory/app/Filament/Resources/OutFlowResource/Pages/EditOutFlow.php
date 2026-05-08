<?php

namespace Modules\Inventory\Filament\Resources\OutFlowResource\Pages;

use App\Filament\Concerns\RedirectsToIndex;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Modules\Inventory\Filament\Resources\OutFlowResource;

class EditOutFlow extends EditRecord
{
    use RedirectsToIndex;

    protected static string $resource = OutFlowResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
