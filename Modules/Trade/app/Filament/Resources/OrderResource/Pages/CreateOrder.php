<?php

namespace Modules\Trade\Filament\Resources\OrderResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\Trade\Filament\Resources\OrderResource\OrderResource;

class CreateOrder extends CreateRecord
{
    protected ?bool $hasDatabaseTransactions = true;

    protected static string $resource = OrderResource::class;

    protected function getRedirectUrl(): string
    {
        $url = static::$resource::getUrl('index');

        $tabKey = ListOrders::getTabKeyForStatus($this->record->status);
        if ($tabKey) {
            $url .= '?tab='.$tabKey;
        }

        return $url;
    }
}
