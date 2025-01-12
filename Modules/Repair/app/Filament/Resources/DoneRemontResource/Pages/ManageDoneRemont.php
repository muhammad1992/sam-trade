<?php

namespace Modules\Repair\Filament\Resources\DoneRemontResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Resources\Pages\ManageRecords;
use Modules\Repair\Filament\Resources\ContractResource;
use Modules\Repair\Filament\Resources\DoneRemontResource;

class ManageDoneRemont extends ManageRecords
{
    protected static string $resource = DoneRemontResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }

    public function getBreadcrumbs(): array
    {
        return [
            'Ремонт',
            'Готовые устройства'
        ];
    }
}
