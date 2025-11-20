<?php

namespace Modules\Inventory\Filament\Resources\WarehouseBalanceResource\Pages;

use Modules\Inventory\Actions\CalculateWarehouseBalanceFromDate;
use Modules\Inventory\Filament\Resources\WarehouseBalanceResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;

class ListWarehouseBalances extends ListRecords
{
    protected static string $resource = WarehouseBalanceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('recalculate')
                ->label('Пересчитать остаток')
                ->color('warning')
                ->icon('heroicon-o-arrow-path')
                ->requiresConfirmation()
                ->action(fn () => CalculateWarehouseBalanceFromDate::run())
        ];
    }
}
