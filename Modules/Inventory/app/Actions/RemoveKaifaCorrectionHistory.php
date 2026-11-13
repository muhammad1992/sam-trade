<?php

namespace Modules\Inventory\Actions;

use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Lorisleiva\Actions\Concerns\AsAction;
use Modules\Inventory\Models\Receipt;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\DeviceStatusOperation;
use Modules\Trade\Models\Order;
use Modules\Trade\Models\StockConfirmation;

class RemoveKaifaCorrectionHistory
{
    use AsAction;

    private const KEY = 'kaifa-021260456968-history-cleanup';

    public string $commandSignature = 'inventory:clean-kaifa-device-history {--apply : Remove the four reviewed history rows}';

    public string $commandDescription = 'Remove the obsolete confirmation, cancelled sale/reservation and baseline for KAIFA 021260456968';

    /** @return array{status: string, serial: string, removed_ids?: list<int>, backup?: string} */
    public function handle(bool $apply = false): array
    {
        return (new Device)->getConnection()->transaction(function () use ($apply): array {
            $device = Device::query()->where('factory_number', '021260456968')->lockForUpdate()->first();
            $this->ensure($device !== null && $device->barcode === '021260456968' && (int) $device->model_id === 1
                && $device->status === DeviceStatusEnum::Sold && $device->active_order_id === 1364,
                'Состояние устройства 021260456968 изменилось.');
            $history = $device->statusOperations()->orderBy('id')->lockForUpdate()->get();
            $receipt = $this->one($history->where('operation_type', 'receipt')->whereNull('cancelled_at'));
            $reservation = $this->one($history->where('operation_type', 'reservation')->whereNull('cancelled_at'));
            $sale = $this->one($history->where('operation_type', 'sale')->whereNull('cancelled_at'));
            $this->ensure($receipt->source_type === Receipt::class && (int) $receipt->source_id === 324
                && $receipt->operation_key === 'kaifa-receipts-324-331-v2:receipt'
                && $reservation->source_type === Order::class && (int) $reservation->source_id === 1364
                && $sale->source_type === Order::class && (int) $sale->source_id === 1364
                && $device->current_status_operation_id === $sale->id,
                'История не соответствует исправленным приходу 324 и продаже 1364.');
            $result = ['status' => 'preview', 'serial' => $device->factory_number];
            $remove = $history->whereNotIn('id', [$receipt->id, $reservation->id, $sale->id]);
            if ($remove->isEmpty()) {
                $this->ensure($receipt->previous_operation_id === null && $reservation->previous_operation_id === $receipt->id
                    && $sale->previous_operation_id === $reservation->id
                    && $reservation->before_state === $receipt->after_state && $sale->before_state === $reservation->after_state,
                    'Цепочка истории повреждена.');

                return array_replace($result, ['status' => 'already_applied']);
            }
            $this->ensure($remove->count() === 4, 'Ожидались только четыре проверенные записи истории.');
            $baseline = $this->one($remove->where('operation_type', 'legacy_baseline')->whereNull('cancelled_at'));
            $confirmationOperation = $this->one($remove->where('operation_type', 'confirmation')->whereNull('cancelled_at'));
            foreach (['reservation', 'sale'] as $type) {
                $cancelled = $this->one($remove->where('operation_type', $type)->whereNotNull('cancelled_at'));
                $this->ensure($cancelled->source_type === Order::class && (int) $cancelled->source_id === 1364,
                    'Отменённая операция относится к другой продаже.');
            }
            $this->ensure($baseline->source_type === Device::class && (int) $baseline->source_id === $device->id
                && $receipt->previous_operation_id === $baseline->id && $receipt->before_state === $baseline->after_state
                && $reservation->previous_operation_id === $confirmationOperation->id
                && $sale->previous_operation_id === $reservation->id
                && $confirmationOperation->source_type === StockConfirmation::class && (int) $confirmationOperation->source_id === 328,
                'Изменились связи исходной истории.');
            $confirmation = StockConfirmation::query()->lockForUpdate()->find(328);
            $this->ensure($confirmation !== null && $confirmation->cancelled_at === null, 'Подтверждение 328 уже изменено.');
            $links = $confirmation->devices()->lockForUpdate()->get();
            $this->ensure($links->count() === 1 && (int) $links->first()->device_id === $device->id
                && (int) $links->first()->device_status_operation_id === $confirmationOperation->id
                && $confirmation->statusOperations()->count() === 1, 'Подтверждение 328 содержит другие устройства или операции.');
            $removeIds = array_values($remove->modelKeys());
            $this->ensure(! DeviceStatusOperation::query()->whereNotIn('id', $history->modelKeys())
                ->whereIn('previous_operation_id', $removeIds)->exists()
                && ! Device::query()->whereKeyNot($device->id)->whereIn('current_status_operation_id', $removeIds)->exists(),
                'На удаляемую историю ссылаются другие записи.');
            $result['removed_ids'] = $removeIds;
            if (! $apply) {
                return $result;
            }

            $backup = 'corrections/'.self::KEY.'-'.Str::uuid().'.json';
            $json = json_encode(['created_at' => now()->toIso8601String(), 'actor_id' => auth()->id(),
                'device' => $device->toArray(), 'operations' => $history->toArray(),
                'confirmation' => $confirmation->toArray(), 'confirmation_devices' => $links->toArray(),
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            $this->ensure(Storage::disk('local')->put($backup, $json, 'private')
                && Storage::disk('local')->get($backup) === $json, 'Не удалось сохранить резервную копию.');

            $receipt->update(['previous_operation_id' => null]);
            $reservedState = array_replace($receipt->after_state, ['status' => 2, 'active_order_id' => 1364]);
            $reservation->update(['previous_operation_id' => $receipt->id,
                'before_state' => $receipt->after_state, 'after_state' => $reservedState]);
            $sale->update(['before_state' => $reservedState, 'after_state' => array_replace($reservedState, ['status' => 3])]);
            $confirmation->devices()->delete();
            $confirmation->update(['cancelled_at' => now(), 'cancelled_by' => auth()->id(), 'cancellation_reason' => self::KEY,
                'note' => trim(($confirmation->note ?? '')."\nУдалена лишняя история по запросу. Копия: ".$backup)]);
            DeviceStatusOperation::query()->whereKey($removeIds)->update(['previous_operation_id' => null]);
            DeviceStatusOperation::query()->whereKey($removeIds)->delete();

            return array_replace($result, ['status' => 'applied', 'backup' => $backup]);
        });
    }

    /** @param Collection<int, DeviceStatusOperation> $operations */
    private function one(Collection $operations): DeviceStatusOperation
    {
        $this->ensure($operations->count() === 1, 'Ожидалась единственная операция заданного типа.');

        return $operations->first();
    }

    private function ensure(bool $condition, string $message): void
    {
        if (! $condition) {
            throw ValidationException::withMessages(['history' => $message]);
        }
    }

    public function asCommand(Command $command): int
    {
        try {
            $result = $this->handle((bool) $command->option('apply'));
        } catch (ValidationException $exception) {
            $command->error($exception->getMessage());

            return Command::FAILURE;
        }
        $command->line(json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        return Command::SUCCESS;
    }
}
