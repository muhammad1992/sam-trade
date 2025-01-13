<?php

namespace Modules\Repair\Filament\Resources\MustBeRemontResource\Pages;

use App\Models\CurrencyRate;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Modules\Repair\Filament\Resources\MustBeRemontResource;
use Modules\Repair\Filament\Resources\RegionResource;
use Modules\Repair\Models\Contract;
use Modules\Repair\Models\Contragent;
use Modules\Repair\Models\Device;
use Modules\Repair\Models\Repair;
use Modules\Repair\Models\RepairPayment;

class EditMustBeRemontRegion extends EditRecord
{
    protected static string $resource = MustBeRemontResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $repair = $this->record;

        $data = [
            'province_id' => $repair->province_id,
            'region_id' => $repair->region_id,
            'comment' => $repair->comment,
            'defect' => $repair->defect
        ];

        $data['contract']['contragent'] = [
            'name' => $repair->contract->contragent->name ?? null,
            'phone' => $repair->contract->contragent->phone ?? null,
            'address' => $repair->contract->contragent->address ?? null,
        ];

        $data['device'] = [
            'factory_number' => $repair->device->factory_number,
            'model_id' => $repair->device->model_id,
        ];

        $data['payments'] = RepairPayment::with('currency')
            ->where('repair_id', $repair->id)
            ->where('for_diagnostics', true)
            ->orderBy('created_at')->get()
            ->map(function ($payment) {
                return [
                    'amount' => $payment->amount,
                    'currency_id' => $payment->currency_id,
                    'cashbox_id' => $payment->cashbox_id,
                    'date' => $payment->date,
                    'id' => $payment->id,
                ];
            })->toArray();

        $data['accountNumber']['company_id'] = $repair->contract->accountNumber->company_id ?? null;

        return parent::mutateFormDataBeforeFill($data);
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        //contragent
        $contragentData = [
            'address' => $data['contract']['contragent']['address'],
            'name' => $data['contract']['contragent']['name'],
            'phone' => $data['contract']['contragent']['phone'],
        ];

        if ($record->contract) {
            Contragent::find($record->contract->contragent->id)->update($contragentData);
        }

        //device
        $deviceData = [
            'factory_number' => $data['device']['factory_number'],
            'model_id' => $data['device']['model_id'],
        ];

        Device::find($record->device->id)->update($deviceData);

        //repair
        $repairData = [
            'region_id' => $data['region_id'],
            'province_id' => $data['province_id'],
            'comment' => $data['comment'],
            'defect' => $data['defect'],
        ];

        $record->update($repairData);

        //payment
        if (!empty($data['payments'])) {
            $existingIds = [];

            foreach ($data['payments'] as $paymentItem) {

                if (isset($paymentItem['id'])) {
                    $payment = RepairPayment::query()
                        ->where([
                            'repair_id' => $record->id,
                            'id' => $paymentItem['id'],
                        ])->first();
                } else {
                    $payment = new RepairPayment();
                }

                $payment->fill([
                    'repair_id' => $record->id,
                    'date' => $paymentItem['date'],
                    'for_diagnostics' => true,
                    'currency_id' => $paymentItem['currency_id'],
                    'cashbox_id' => $paymentItem['cashbox_id'],
                    'amount' => $paymentItem['amount'],
                    'amount_uzs' => $paymentItem['amount'] * CurrencyRate::getRate($paymentItem['date'], $paymentItem['currency_id']),
                ])
                    ->save();

                $existingIds[] = $payment->id;
            }

            // Delete old payments not in the updated list
            RepairPayment::where('repair_id', $record->id)
                ->where('for_diagnostics', true)
                ->whereNotIn('id', $existingIds)
                ->delete();
        }

        return $record;
    }
}
