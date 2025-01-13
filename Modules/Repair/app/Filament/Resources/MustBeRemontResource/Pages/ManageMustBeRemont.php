<?php

namespace Modules\Repair\Filament\Resources\MustBeRemontResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Resources\Pages\ManageRecords;
use Modules\Repair\Filament\Resources\ContractResource;
use Modules\Repair\Filament\Resources\DoneRemontResource;
use Modules\Repair\Filament\Resources\MustBeRemontResource;

class ManageMustBeRemont extends ManageRecords
{
    protected static string $resource = MustBeRemontResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
        ];
    }

    public function getBreadcrumbs(): array
    {
        return [
            'Ремонт',
            'Ремонтируемые устройства'
        ];
    }
}
