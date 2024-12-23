<?php

namespace Modules\Cash\Filament\Resources\PrixodResource\Pages;

use Modules\Cash\Filament\Resources\PrixodResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditPrixod extends EditRecord
{
    protected static string $resource = PrixodResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
