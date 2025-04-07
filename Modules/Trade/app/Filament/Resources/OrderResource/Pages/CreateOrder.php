<?php

namespace Modules\Trade\Filament\Resources\OrderResource\Pages;

use Modules\Trade\Filament\Resources\OrderResource;
use Filament\Resources\Pages\CreateRecord;

class CreateOrder extends CreateRecord
{
    protected static string $resource = OrderResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->previousUrl ?? static::$resource::getUrl('index');
    }
}
