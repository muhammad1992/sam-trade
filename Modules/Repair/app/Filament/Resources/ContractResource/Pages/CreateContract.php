<?php

namespace Modules\Repair\Filament\Resources\ContractResource\Pages;

use App\Models\CurrencyRate;
use Filament\Resources\Pages\CreateRecord;
use Modules\Repair\Filament\Resources\ContractResource;
use Illuminate\Database\Eloquent\Model;
use Modules\Repair\Models\Contract;
use Modules\Repair\Models\Contragent;
use Modules\Repair\Models\Device;
use Modules\Repair\Models\Repair;
use Modules\Repair\Models\RepairPayment;


class CreateContract extends CreateRecord
{
    protected static string $resource = ContractResource::class;

    protected function getHeaderActions(): array
    {
        return [

        ];
    }

    protected function getRedirectUrl(): string
    {
        return static::$resource::getUrl('index');
    }

    protected static bool $canCreateAnother = false;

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
            'device_id' => $device->id,
            'contract_id' => $contact->id,
        ];

        $repair = Repair::create($repairData);

        //payment
        if (!empty($data['payment'])) {
            foreach ($data['payment'] as $paymentData) {
                RepairPayment::create([
                    'repair_id' => $repair->id,
                    'date' => $paymentData['date'],
                    'for_diagnostics' => true,
                    'currency_id' => $paymentData['currency_id'],
                    'cashbox_id' => $paymentData['cashbox_id'],
                    'amount' => $paymentData['amount'],
                    'amount_uzs' => $paymentData['amount'] * CurrencyRate::getRate($paymentData['date'], $paymentData['currency_id']),
                ]);
            }
        }

        return $contact;
    }
}
