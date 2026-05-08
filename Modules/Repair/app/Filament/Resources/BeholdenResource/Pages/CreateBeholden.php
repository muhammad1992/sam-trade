<?php

namespace Modules\Repair\Filament\Resources\BeholdenResource\Pages;

use App\Filament\Concerns\RedirectsToIndex;
use Filament\Resources\Pages\CreateRecord;
use Modules\Repair\Filament\Resources\BeholdenResource;

class CreateBeholden extends CreateRecord
{
    use RedirectsToIndex;

    protected static string $resource = BeholdenResource::class;
}
