<?php

namespace Modules\Repair\Filament\Resources\DefectOptionsResource\Pages;

use App\Filament\Concerns\RedirectsToIndex;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Modules\Repair\Filament\Resources\DefectOptionsResource;

class EditDefectOptions extends EditRecord
{
    use RedirectsToIndex;

    protected static string $resource = DefectOptionsResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
