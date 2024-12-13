<?php

namespace Modules\Repair\Filament\Resources\CertificateDoneRemontResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Modules\Repair\Filament\Resources\CertificateDoneRemontResource;
use Modules\Repair\Filament\Resources\ContractResource;
use Modules\Repair\Filament\Resources\DoneRemontResource;

class ListCertificateDoneRemont extends ListRecords
{
    protected static string $resource = CertificateDoneRemontResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
