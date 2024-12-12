<?php

namespace Modules\Repair\Filament\Resources\ContractResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\Repair\Filament\Resources\ContractResource;
use Illuminate\Database\Eloquent\Model;
use Modules\Repair\Models\Contragent;
use Modules\Repair\Models\Device;
use Modules\Repair\Models\Repair;


class CreateContract extends CreateRecord
{
    protected static string $resource = ContractResource::class;

    protected function getHeaderActions(): array
    {
        return [

        ];
    }

    protected function handleRecordCreation(array $data): Model
    {
        $deviceData = [
            'factory_number' => $data['device']['factory_number'],
            'model' => $data['device']['model'],
        ];

        $device = Device::create($deviceData);

        $contragentData = [
            'address' => $data['contragent']['address'],
            'name' => $data['contragent']['name'],
            'phone' => $data['contragent']['phone'],
        ];

        $contragent = Contragent::create($contragentData);

        $data['contragent_id'] = $contragent->id;
        $contact =static::getModel()::create($data);

        $repairData = [
            'region_id' => $data['repair']['region_id'],
            'seal_name' => $data['repair']['seal_name'],
            'province_id' => $data['repair']['province_id'],
            'comment' => $data['repair']['comment'],
            'defect' => $data['defect'],
            'device_id' => $device->id,
            'contract_id' => $contact->id,
        ];

        $repair = Repair::create($repairData);


        return $contact;
    }
}
