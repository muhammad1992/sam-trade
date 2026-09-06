<?php

namespace Modules\Trade\Filament\Resources\OrderResource\Pages;

use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Modules\Trade\Filament\Resources\OrderResource\OrderResource;

class EditOrder extends EditRecord
{
    protected ?bool $hasDatabaseTransactions = true;

    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make()->color('info'),
            DeleteAction::make(),
        ];
    }

    public function getRelationManagers(): array
    {
        return [];
    }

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
