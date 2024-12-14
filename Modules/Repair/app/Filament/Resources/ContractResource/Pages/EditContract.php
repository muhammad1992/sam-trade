<?php

namespace Modules\Repair\Filament\Resources\ContractResource\Pages;

use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Modules\Repair\Filament\Resources\ContractResource;
use Modules\Repair\Models\Contragent;
use Modules\Repair\Models\Device;
use Modules\Repair\Models\Repair;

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
            'model_id' => $contract->repair->device->model_id,
        ];

        $data['accountNumber']['company_id'] = $contract->accountNumber->company_id;

        return parent::mutateFormDataBeforeFill($data);
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $deviceData = [
            'factory_number' => $data['device']['factory_number'],
            'model_id' => $data['device']['model_id'],
        ];

        Device::find($record->repair->device->id)->update($deviceData);

        $contragentData = [
            'address' => $data['contragent']['address'],
            'name' => $data['contragent']['name'],
            'phone' => $data['contragent']['phone'],
        ];

        Contragent::find($record->contragent->id)->update($contragentData);

        $repairData = [
            'region_id' => $data['repair']['region_id'],
            'province_id' => $data['repair']['province_id'],
            'comment' => $data['repair']['comment'],
            'defect' => $data['repair']['defect'],
        ];

        Repair::find($record->repair->id)->update($repairData);

        return parent::handleRecordUpdate($record, $data);
    }
}
