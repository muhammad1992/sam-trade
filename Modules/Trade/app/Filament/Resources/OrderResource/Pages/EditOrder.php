<?php

namespace Modules\Trade\Filament\Resources\OrderResource\Pages;

use Filament\Actions\DeleteAction;
use Modules\Trade\Filament\Resources\OrderResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditOrder extends EditRecord
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
} 