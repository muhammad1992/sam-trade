<?php

namespace Modules\Inventory\Filament\Resources\RepairUsedPartResource\Pages;

use App\Filament\Concerns\RedirectsToIndex;
use Filament\Resources\Pages\CreateRecord;
use Modules\Inventory\Filament\Resources\RepairUsedPartResource;

class CreateRepairUsedPart extends CreateRecord
{
    use RedirectsToIndex;

    protected static string $resource = RepairUsedPartResource::class;
}
