<?php

namespace Modules\Repair\Filament\Resources\ContractResource\Pages;

use App\Models\CurrencyRate;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Actions\Action;
use Illuminate\Database\Eloquent\Model;
use Modules\Repair\Filament\Resources\ContractResource;
use Modules\Repair\Models\Contract;
use Modules\Repair\Models\Contragent;
use Modules\Repair\Models\Device;
use Modules\Repair\Models\Repair;
use Modules\Repair\Models\RepairPayment;

class EditContract extends EditRecord
{
    protected static string $resource = ContractResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('print')
                ->label('Договор Уз')
                ->icon('heroicon-o-printer')
                ->url(fn(Model $record) => route('repair.contract.print', $record->id))
                ->openUrlInNewTab()
                ->color('success'),

            Action::make('print')
                ->label('Договор Ру')
                ->icon('heroicon-o-printer')
                ->url(fn(Model $record) => route('repair.contract.print', [$record->id, 'ru']))
                ->openUrlInNewTab()
                ->color('success'),

            DeleteAction::make()->icon('heroicon-o-trash'),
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

        $data['payment'] = RepairPayment::with('currency')
            ->where('repair_id', $contract->repair->id)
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

        $data['accountNumber']['company_id'] = $contract->accountNumber->company_id;

        return parent::mutateFormDataBeforeFill($data);
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        //contragent
        $contragentData = [
            'address' => $data['contragent']['address'],
            'name' => $data['contragent']['name'],
            'phone' => $data['contragent']['phone'],
        ];

        Contragent::find($record->contragent->id)->update($contragentData);

        //contract
        /** @var Contract $contract */
        $contract = parent::handleRecordUpdate($record, $data);
        $contractDate = $contract->date;

        //device
        $deviceData = [
            'factory_number' => $data['device']['factory_number'],
            'model_id' => $data['device']['model_id'],
        ];

        Device::find($record->repair->device->id)->update($deviceData);

        //repair
        $repairData = [
            'receipt_date' => $contractDate,
            'region_id' => $data['repair']['region_id'],
            'province_id' => $data['repair']['province_id'],
            'comment' => $data['repair']['comment'],
            'defect' => $data['repair']['defect'],
        ];

        Repair::find($record->repair->id)->update($repairData);

        //payment
        if (!empty($data['payment'])) {
            $existingIds = [];

            foreach ($data['payment'] as $payment) {
                $paymentRecord = RepairPayment::updateOrCreate(
                    [
                        'repair_id' => $record->repair->id,
                    ],
                    [
                        'date' => $payment['date'],
                        'for_diagnostics' => true,
                        'currency_id' => $payment['currency_id'],
                        'cashbox_id' => $payment['cashbox_id'],
                        'amount' => $payment['amount'],
                        'amount_uzs' => $payment['amount'] * CurrencyRate::getRate($payment['date'], $payment['currency_id']),
                    ]
                );

                $existingIds[] = $paymentRecord->id;
            }

            // Delete old payments not in the updated list
            RepairPayment::where('repair_id', $record->repair->id)
                ->where('for_diagnostics', true)
                ->whereNotIn('id', $existingIds)
                ->delete();
        }

        return $contract;
    }
}
