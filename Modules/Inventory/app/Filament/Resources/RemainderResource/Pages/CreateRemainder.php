<?php

namespace Modules\Inventory\Filament\Resources\RemainderResource\Pages;

use App\Filament\Concerns\RedirectsToIndex;
use Filament\Resources\Pages\CreateRecord;
use Modules\Inventory\Filament\Resources\RemainderResource;

class CreateRemainder extends CreateRecord
{
    use RedirectsToIndex;

    protected static string $resource = RemainderResource::class;
}
