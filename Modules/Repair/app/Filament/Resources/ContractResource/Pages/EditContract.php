<?php

namespace Modules\Repair\Filament\Resources\ContractResource\Pages;

use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;
use Modules\Repair\Filament\Resources\ContractResource;

class EditContract extends EditRecord
{
    protected static string $resource = ContractResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $contract = $this->record;

        $data['repair'] = [
            'province_id' => $contract->repair->province_id,
            'region_id' => $contract->repair->region_id,
            'comment' => $contract->repair->comment,
            'defect' => $contract->repair->defect
        ];

        $data['contragent'] = [
            'name' => $contract->contragent->name,
            'phone' => $contract->contragent->phone,
            'address' => $contract->contragent->address,
        ];

        $data['device'] = [
            'factory_number' => $contract->repair->device->factory_number,
            'model' => $contract->repair->device->model,
        ];

        $data['accountNumber']['company_id'] = $contract->accountNumber->company_id;

        return parent::mutateFormDataBeforeFill($data);
    }
}
