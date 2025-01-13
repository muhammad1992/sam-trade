<?php

namespace Modules\Repair\Filament\Resources\MustBeRemontResource\Pages;

use App\Models\CurrencyRate;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Modules\Repair\Filament\Resources\MustBeRemontResource;
use Modules\Repair\Models\Contract;
use Modules\Repair\Models\Contragent;
use Modules\Repair\Models\Device;
use Modules\Repair\Models\Repair;
use Modules\Repair\Models\RepairPayment;


class CreateMustBeRemont extends CreateRecord
{
    protected static string $resource = MustBeRemontResource::class;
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
            'address' => $data['contract']['contragent']['address'],
            'name' => $data['contract']['contragent']['name'],
            'phone' => $data['contract']['contragent']['phone'],
        ];

        $contragent = Contragent::create($contragentData);

        $data['contragent_id'] = $contragent->id;

        //device
        $deviceData = [
            'factory_number' => $data['device']['factory_number'],
            'model_id' => $data['device']['model_id'],
        ];

        $device = Device::create($deviceData);

        //repair
        $repairData = [
            'region_id' => $data['region_id'],
            'province_id' => $data['province_id'],
            'comment' => $data['comment'],
            'defect' => $data['defect'],
            'device_id' => $device->id,
        ];

        $repair = static::getModel()::create($repairData);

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
                    'amount_uzs' => $paymentItem['amount'] * CurrencyRate::getRate($paymentItem['date'], $paymentItem['currency_id']),
                ]);
            }
        }

        return $repair;
    }
}
