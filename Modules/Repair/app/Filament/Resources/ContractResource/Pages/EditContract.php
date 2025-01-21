<?php

namespace Modules\Repair\Filament\Resources\ContractResource\Pages;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Modules\Cash\Models\CurrencyRate;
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
                ->label('Шартнома')
                ->icon('heroicon-o-printer')
                ->url(fn(Model $record) => route('repair.contract.print', $record->id))
                ->openUrlInNewTab()
                ->color('success'),

            Action::make('print')
                ->label('Договор')
                ->icon('heroicon-o-printer')
                ->url(fn(Model $record) => route('repair.contract.print', [$record->id, 'ru']))
                ->openUrlInNewTab()
                ->color('success'),

            DeleteAction::make()->icon('heroicon-o-trash'),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->previousUrl ?? static::$resource::getUrl('index');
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

        $data['payments'] = RepairPayment::with('currency')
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
        if (!empty($data['payments'])) {
            $existingIds = [];

            foreach ($data['payments'] as $paymentItem) {

                if (isset($paymentItem['id'])) {
                    $payment = RepairPayment::query()
                        ->where([
                            'repair_id' => $record->repair->id,
                            'id' => $paymentItem['id'],
                        ])->first();
                } else {
                    $payment = new RepairPayment();
                }

                $payment->fill([
                    'repair_id' => $record->repair->id,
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
            RepairPayment::where('repair_id', $record->repair->id)
                ->where('for_diagnostics', true)
                ->whereNotIn('id', $existingIds)
                ->delete();
        }

        return $contract;
    }
}
