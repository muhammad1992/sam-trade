<?php

namespace Modules\Repair\Filament\Resources\CertificateMustBeRemontResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Resources\Pages\ManageRecords;
use Modules\Repair\Filament\Resources\CertificateDoneRemontResource;
use Modules\Repair\Filament\Resources\CertificateMustBeRemontResource;
use Modules\Repair\Filament\Resources\ContractResource;
use Modules\Repair\Filament\Resources\DoneRemontResource;

class ManageCertificateMustBeRemont extends ManageRecords
{
    protected static string $resource = CertificateMustBeRemontResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }

    public function getBreadcrumbs(): array
    {
        return [
            'Сертификат',
            'Требуется оформление'
        ];
    }
}
