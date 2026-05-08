<?php

namespace Modules\Repair\Filament\Resources\AccountNumberResource\Pages;

use App\Filament\Concerns\RedirectsToIndex;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Modules\Repair\Filament\Resources\AccountNumberResource;

class EditAccountNumber extends EditRecord
{
    use RedirectsToIndex;

    protected static string $resource = AccountNumberResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
