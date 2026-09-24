<?php

namespace Modules\Inventory\Actions;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Lorisleiva\Actions\Concerns\AsAction;
use Modules\Inventory\Models\Receipt;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\DeviceStatusOperation;

class MergeReceipts
{
    use AsAction;

    /** @param Collection<int, Receipt> $records */
    public function handle(Collection $records): Receipt
    {
        return (new Receipt)->getConnection()->transaction(function () use ($records): Receipt {
            $ids = array_unique($records->modelKeys());
            $receipts = Receipt::query()->whereKey($ids)->orderBy('id')->lockForUpdate()
                ->with(['devices', 'statusOperations'])->get();

            if (count($ids) < 2 || $receipts->count() !== count($ids)) {
                throw ValidationException::withMessages(['receipts' => 'Выберите минимум два существующих прихода.']);
            }

            $target = $receipts->first();
            $deviceIds = [];

            foreach ($receipts as $receipt) {
                Gate::authorize('update', $receipt);
                Gate::authorize('delete', $receipt);

                if ($receipt->item_id !== $target->item_id
                    || $receipt->warehouse_id !== $target->warehouse_id
                    || ! $receipt->date->isSameDay($target->date)
                    || $receipt->cost !== $target->cost) {
                    throw ValidationException::withMessages(['receipts' => 'Можно объединить только приходы одного товара с одинаковыми складом, датой и ценой.']);
                }

                $receiptDeviceIds = $receipt->devices->modelKeys();
                $receiptDeviceIds = array_unique([...$receiptDeviceIds, ...$receipt->statusOperations->pluck('device_id')->all()]);

                if (array_intersect($deviceIds, $receiptDeviceIds) !== []) {
                    throw ValidationException::withMessages(['receipts' => 'В выбранных приходах повторяются устройства. Проверьте заводские номера.']);
                }

                $deviceIds = [...$deviceIds, ...$receiptDeviceIds];
            }

            Device::query()->whereKey($deviceIds)->orderBy('id')->lockForUpdate()->get();

            $sources = $receipts->skip(1);
            $amount = $receipts->sum('amount');
            $this->moveDeviceHistory($target, $sources->modelKeys(), $deviceIds);

            foreach ($sources as $source) {
                $target->devices()->syncWithoutDetaching($source->devices->modelKeys());
                $source->devices()->detach();

                /** The quantity and device effects now belong to the target, including after a restore. */
                $source->amount = 0;
                $source->saveQuietly();
                $source->deleteQuietly();
            }

            $target->amount = $amount;
            $target->note = $receipts->pluck('note')->filter(fn (?string $note): bool => filled($note))->unique()->implode("\n") ?: null;
            $target->save();

            return $target;
        });
    }

    /**
     * @param  list<int>  $sourceIds
     * @param  list<int>  $deviceIds
     */
    private function moveDeviceHistory(Receipt $target, array $sourceIds, array $deviceIds): void
    {
        $operations = DeviceStatusOperation::query()->whereIn('device_id', $deviceIds)
            ->orderBy('id')->lockForUpdate()->get();

        foreach ($operations as $operation) {
            if ($operation->source_type === $target->getMorphClass() && in_array($operation->source_id, $sourceIds, true)) {
                $operation->source_id = $target->id;
            }

            foreach (['before_state', 'after_state'] as $attribute) {
                $state = $operation->{$attribute};

                if (($state['availability_source_type'] ?? null) === $target->getMorphClass()
                    && in_array($state['availability_source_id'] ?? null, $sourceIds, true)) {
                    $state['availability_source_id'] = $target->id;
                    $operation->{$attribute} = $state;
                }
            }

            if ($operation->isDirty()) {
                $operation->save();
            }
        }
    }
}
