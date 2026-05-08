<?php

namespace Modules\Inventory\Filament\Resources\OutFlowResource\Pages;

use App\Filament\Concerns\RedirectsToIndex;
use Filament\Resources\Pages\CreateRecord;
use Modules\Inventory\Filament\Resources\OutFlowResource;

class CreateOutFlow extends CreateRecord
{
    use RedirectsToIndex;

    protected static string $resource = OutFlowResource::class;
}
