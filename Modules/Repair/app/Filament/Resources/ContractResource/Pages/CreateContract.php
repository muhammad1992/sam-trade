<?php

namespace Modules\Repair\Filament\Resources\ContractResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Modules\Cash\Models\Currency;
use Modules\Cash\Models\CurrencyRate;
use Modules\Repair\Filament\Resources\ContractResource;
use Modules\Repair\Models\Contract;
use Modules\Repair\Models\Contragent;
use Modules\Repair\Models\Device;
use Modules\Repair\Models\Repair;
use Modules\Repair\Models\RepairPayment;


class CreateContract extends CreateRecord
{
    protected static string $resource = ContractResource::class;
    protected static bool $canCreateAnother = false;

    protected function getHeaderActions(): array
    {
        return [

        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->previousUrl ?? static::$resource::getUrl('index');
    }

    protected function handleRecordCreation(array $data): Model
    {
        //contragent
        $contragentData = [
            'address' => $data['contragent']['address'],
            'name' => $data['contragent']['name'],
            'phone' => $data['contragent']['phone'],
        ];

        $contragent = Contragent::create($contragentData);

        $data['contragent_id'] = $contragent->id;

        $baseNumber = $data['number'];

        $parts = explode('/', $baseNumber);
        $prefix = $parts[0];
        $suffix = $parts[1];

        $counter = 1;
        $newSuffix = $suffix;

        while (Contract::where('number', "$prefix/$newSuffix")->exists()) {
            $newSuffix = str_pad((int)$suffix + $counter, strlen($suffix), '0', STR_PAD_LEFT);
            $counter++;
        }

        $data['number'] = "$prefix/$newSuffix";


        //contract
        /** @var Contract $contact */
        $contact = static::getModel()::create($data);
        $contractDate = $contact->date;

        //device
        $deviceData = [
            'factory_number' => $data['device']['factory_number'],
            'model_id' => $data['device']['model_id'],
        ];

        $device = Device::create($deviceData);

        //repair
        $repairData = [
            'receipt_date' => $contractDate,
            'region_id' => $data['repair']['region_id'],
            'province_id' => $data['repair']['province_id'],
            'comment' => $data['repair']['comment'],
            'defect' => $data['repair']['defect'],
            'payment' => 0,
            'device_id' => $device->id,
            'contract_id' => $contact->id,
        ];

        $repair = Repair::create($repairData);

        //payment
        if (!empty($data['payments'])) {
            foreach ($data['payments'] as $paymentItem) {
                RepairPayment::create([
                    'repair_id' => $repair->id,
                    'date' => $paymentItem['date'],
                    'for_diagnostics' => true,
                    'currency_id' => $paymentItem['currency_id'],
                    'cashbox_id' => $paymentItem['cashbox_id'],
                    'amount' => $paymentItem['amount'],
                ]);
            }
        }

        return $contact;
    }
}
