<?php

namespace Modules\Inventory\Actions;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Lorisleiva\Actions\Concerns\AsAction;
use Modules\Inventory\Models\Receipt;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Enums\OrderStatusesEnum;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\DevicePackage;
use Modules\Trade\Models\DeviceStatusOperation;
use Modules\Trade\Models\Order;
use Modules\Trade\Models\StockConfirmationDevice;

class CorrectKaifaReceiptSerials
{
    use AsAction;

    private const KEY = 'kaifa-receipts-324-331-v1';

    private const HISTORY_KEY = 'kaifa-receipts-324-331-v2';

    private const FIRST_SERIAL = '021260456968';

    private const SECOND_SERIAL = '021260457968';

    public string $commandSignature = 'inventory:correct-kaifa-receipt-serials
        {--apply : Apply the correction; otherwise only validate and preview}
        {--actor= : User ID recorded in the correction history}';

    public string $commandDescription = 'Correct the two mixed KAIFA serials in receipts 324 and 331, preserving completed sales';

    /** @return array{status: string, receipts: array<int, array{before: int, after: int}>, devices: array<string, int>, backup?: string} */
    public function handle(bool $apply = false, ?int $actorId = null): array
    {
        $actorId ??= auth()->id();
        $this->ensure($actorId === null || User::query()->whereKey($actorId)->exists(), 'Пользователь для истории не найден.');

        return (new Receipt)->getConnection()->transaction(function () use ($apply, $actorId): array {
            /** @var Collection<int, Receipt> $receipts */
            $receipts = Receipt::query()->whereKey([324, 331])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $this->ensure($receipts->count() === 2, 'Приходы 324 и 331 должны существовать и не быть удалены.');
            $firstReceipt = $receipts->get(324);
            $secondReceipt = $receipts->get(331);
            foreach ($receipts as $receipt) {
                $date = $receipt->id === 324 ? '2026-10-24' : '2026-10-31';
                $this->ensure((int) $receipt->item_id === 1 && (int) $receipt->warehouse_id === 2
                    && $receipt->date->toDateString() === $date, "Изменились реквизиты прихода {$receipt->id}.");
            }
            $this->ensure((int) $firstReceipt->amount === 720 && in_array((int) $secondReceipt->amount, [1139, 1140], true),
                'Ожидалось количество 720 и 1139 (либо уже исправленное 1140).');

            /** @var Collection<string, Device> $devices */
            $devices = Device::query()->whereIn('factory_number', [self::FIRST_SERIAL, self::SECOND_SERIAL])
                ->orderBy('id')->lockForUpdate()->get()->keyBy('factory_number');
            $this->ensure($devices->count() === 2, 'Оба заводских номера должны существовать.');
            $firstDevice = $devices->get(self::FIRST_SERIAL);
            $secondDevice = $devices->get(self::SECOND_SERIAL);
            $operations = DeviceStatusOperation::query()->whereIn('device_id', $devices->modelKeys())
                ->orderBy('id')->lockForUpdate()->get();
            $markers = $operations->where('operation_key', self::KEY.':audit');
            $result = [
                'status' => 'preview',
                'receipts' => [324 => ['before' => (int) $firstReceipt->amount, 'after' => 720],
                    331 => ['before' => (int) $secondReceipt->amount, 'after' => 1140]],
                'devices' => [self::FIRST_SERIAL => 324, self::SECOND_SERIAL => 331],
            ];

            $rewritten = $operations->where('operation_key', self::HISTORY_KEY.':receipt');
            if ($rewritten->isNotEmpty()) {
                $this->ensure($rewritten->count() === 2 && $rewritten->whereNotNull('cancelled_at')->isEmpty(),
                    'Обнаружено неполное исправление истории.');
                $this->assertCorrected($firstReceipt, $secondReceipt, $firstDevice, $secondDevice);
                $this->assertHistory($firstDevice, $firstReceipt);
                $this->assertHistory($secondDevice, $secondReceipt);

                return array_replace($result, ['status' => 'already_applied']);
            }

            if ($markers->isNotEmpty()) {
                $this->ensure($markers->count() === 2 && $markers->pluck('device_id')->unique()->count() === 2
                    && $markers->whereNotNull('cancelled_at')->isEmpty(), 'Обнаружено неполное или отменённое исправление.');
                $this->assertCorrected($firstReceipt, $secondReceipt, $firstDevice, $secondDevice);
            } else {
                $this->ensure($firstDevice->receipts()->count() === 0
                    && $secondDevice->receipts()->pluck('receipts.id')->all() === [324], 'Связи заводских номеров с приходами изменились.');
                $this->ensure($firstReceipt->devices()->count() === 720 && $secondReceipt->devices()->count() === 1139,
                    'Количество заводских номеров в приходах изменилось.');
            }
            $this->validateDevice($firstDevice, 1364, 'C11A01720018451', $operations);
            $this->validateDevice($secondDevice, 1386, 'C11A01720018519', $operations);
            $plan = $this->historyPlan($firstDevice, $secondDevice, $operations);

            if (! $apply) {
                return $result;
            }

            $backup = 'corrections/'.self::HISTORY_KEY.'-'.Str::uuid().'.json';
            $snapshot = [
                'created_at' => now()->toIso8601String(), 'actor_id' => $actorId,
                'devices' => $devices->values()->toArray(), 'receipts' => $receipts->values()->toArray(),
                'operations' => $operations->values()->toArray(),
                'receipt_links' => $devices->map(fn (Device $device): array => $device->receipts()->get()->toArray())->all(),
                'order_links' => $devices->map(fn (Device $device): array => $device->orderItems()->withTrashed()->get()->toArray())->all(),
            ];
            $json = json_encode($snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            $this->ensure(Storage::disk('local')->put($backup, $json, 'private')
                && Storage::disk('local')->get($backup) === $json, 'Не удалось сохранить резервную копию истории.');

            $firstReceipt->devices()->detach($secondDevice->id);
            $firstReceipt->devices()->syncWithoutDetaching([$firstDevice->id]);
            $secondReceipt->devices()->syncWithoutDetaching([$secondDevice->id]);
            $this->rewriteHistory($firstDevice, $secondDevice, $firstReceipt, $secondReceipt, $plan, $actorId);

            foreach ($receipts as $receipt) {
                $receipt->amount = $receipt->id === 324 ? 720 : 1140;
                $lines = preg_split('/\R/u', $receipt->note ?? '') ?: [];
                $lines = array_filter($lines, fn (string $line): bool => ! str_starts_with($line, '['.self::KEY.']'));
                $receipt->note = trim(implode("\n", $lines)."\n[".self::HISTORY_KEY.'] История номеров '
                    .self::FIRST_SERIAL.' и '.self::SECOND_SERIAL.' исправлена на даты приходов. Копия: '.$backup);
                $receipt->saveQuietly();
            }
            $this->assertCorrected($firstReceipt, $secondReceipt, $firstDevice, $secondDevice);
            $this->assertHistory($firstDevice, $firstReceipt);
            $this->assertHistory($secondDevice, $secondReceipt);
            CalculateWarehouseBalanceFromDate::run('2026-10-24');

            return array_replace($result, ['status' => 'applied', 'backup' => $backup]);
        });
    }

    /** @param Collection<int, DeviceStatusOperation> $operations */
    private function validateDevice(Device $device, int $orderId, string $packageBarcode, Collection $operations): void
    {
        $package = DevicePackage::query()->where('barcode', $packageBarcode)->lockForUpdate()->first();
        $this->ensure($package !== null && (int) $package->model_id === 1
            && (int) $device->device_package_id === $package->id && $package->devices()->count() === 12,
            "Изменилась коробка {$packageBarcode}.");
        $this->ensure($device->barcode === $device->factory_number && (int) $device->model_id === 1
            && $device->status === DeviceStatusEnum::Sold && $device->active_order_id === $orderId,
            "Изменилось состояние устройства {$device->factory_number}.");
        $order = Order::query()->lockForUpdate()->find($orderId);
        $this->ensure($order !== null && $order->status === OrderStatusesEnum::COMPLETED,
            "Продажа {$orderId} не завершена или удалена.");
        $items = $device->orderItems()->whereHas('order', fn ($query) => $query->where('status', OrderStatusesEnum::COMPLETED))->get();
        $this->ensure($items->count() === 1 && (int) $items->first()->order_id === $orderId
            && (int) $items->first()->item_id === 1 && (int) $items->first()->warehouse_id === 2,
            "Изменились строки продажи устройства {$device->factory_number}.");
        $current = $operations->firstWhere('id', $device->current_status_operation_id);
        if ($current?->operation_key === self::KEY.':audit' && $current->cancelled_at === null) {
            $receiptOperation = $operations->firstWhere('id', $current->previous_operation_id);
            $this->ensure($receiptOperation?->operation_key === self::KEY.':receipt'
                && $receiptOperation->cancelled_at === null && (int) $receiptOperation->device_id === $device->id,
                'Нарушена цепочка предыдущего исправления.');
            $current = $operations->firstWhere('id', $receiptOperation->previous_operation_id);
        }
        $this->ensure($current !== null && (int) $current->device_id === $device->id
            && $current->operation_type === 'sale' && $current->cancelled_at === null
            && $current->source_type === $order->getMorphClass() && (int) $current->source_id === $orderId,
            "После продажи устройства {$device->factory_number} появились другие операции.");
        $state = $current->after_state;
        $this->ensure(($state['status'] ?? null) === DeviceStatusEnum::Sold->value
            && ($state['active_order_id'] ?? null) === $orderId
            && ($state['device_package_id'] ?? null) === $package->id && ($state['model_id'] ?? null) === 1,
            "История устройства {$device->factory_number} не совпадает с текущим состоянием.");
    }

    /**
     * @param  Collection<int, DeviceStatusOperation>  $operations
     * @return array<string, mixed>
     */
    private function historyPlan(Device $first, Device $second, Collection $operations): array
    {
        $a = $operations->where('device_id', $first->id);
        $b = $operations->where('device_id', $second->id);
        $originalReceipt = $this->one($b->where('operation_type', 'receipt')->where('source_id', 324));
        $this->ensure($originalReceipt->source_type === Receipt::class
            && ($originalReceipt->cancelled_at === null || $originalReceipt->cancellation_reason === self::KEY),
            'Исходный приход отменён другой операцией.');
        $plan = [
            'first_baseline' => $this->one($a->where('operation_type', 'legacy_baseline')),
            'second_baseline' => $this->one($b->where('operation_type', 'legacy_baseline')),
            'first_receipt' => $originalReceipt,
            'confirmation' => $this->one($a->where('operation_type', 'confirmation')->whereNull('cancelled_at')),
            'first_reservation' => $this->one($a->where('operation_type', 'reservation')->where('source_id', 1364)->whereNull('cancelled_at')),
            'first_sale' => $this->one($a->where('operation_type', 'sale')->where('source_id', 1364)->whereNull('cancelled_at')),
            'cancelled_reservation' => $this->one($b->where('operation_type', 'reservation')->where('source_id', 1364)->whereNotNull('cancelled_at')),
            'cancelled_sale' => $this->one($b->where('operation_type', 'sale')->where('source_id', 1364)->whereNotNull('cancelled_at')),
            'second_reservation' => $this->one($b->where('operation_type', 'reservation')->where('source_id', 1386)->whereNull('cancelled_at')),
            'second_sale' => $this->one($b->where('operation_type', 'sale')->where('source_id', 1386)->whereNull('cancelled_at')),
        ];
        $secondReceipt = $b->where('operation_key', self::KEY.':receipt');
        $this->ensure($secondReceipt->count() <= 1, 'Повторное исправление прихода.');
        $plan['second_receipt'] = $secondReceipt->first();
        $keepIds = collect($plan)->filter()->pluck('id')->all();
        $remove = $operations->whereNotIn('id', $keepIds);
        foreach ($remove as $operation) {
            $allowed = ($operation->operation_type === 'placement' && $operation->source_type === Device::class
                    && (int) $operation->source_id === (int) $operation->device_id)
                || ($operation->operation_type === 'release' && (int) $operation->device_id === $second->id
                    && $operation->source_type === Order::class && (int) $operation->source_id === 1364)
                || in_array($operation->operation_key, [self::KEY.':receipt', self::KEY.':audit'], true);
            $this->ensure($allowed && $operation->cancelled_at === null,
                "Неожиданная операция истории {$operation->id}; исправление остановлено.");
        }
        $removeIds = $remove->modelKeys();
        $this->ensure(! StockConfirmationDevice::query()->whereIn('device_status_operation_id', $removeIds)->exists()
            && ! DeviceStatusOperation::query()->whereNotIn('device_id', [$first->id, $second->id])
                ->whereIn('previous_operation_id', $operations->modelKeys())->exists(), 'На историю ссылаются другие устройства или подтверждения.');
        $legacyItems = $second->orderItems()->withTrashed()->where('order_id', 1364)->get();
        foreach ($legacyItems as $item) {
            $this->ensure($item->trashed() && (int) $item->item_id === 1
                && ! $item->devices()->whereKey($first->id)->exists(), 'Неожиданная старая строка продажи 1364.');
        }
        $plan['remove_ids'] = $removeIds;
        $plan['legacy_items'] = $legacyItems;

        return $plan;
    }

    /** @param Collection<int, DeviceStatusOperation> $operations */
    private function one(Collection $operations): DeviceStatusOperation
    {
        $this->ensure($operations->count() === 1, 'Ожидалась единственная операция заданного типа.');

        return $operations->first();
    }

    /** @param array<string, mixed> $plan */
    private function rewriteHistory(Device $first, Device $second, Receipt $firstReceipt, Receipt $secondReceipt,
        array $plan, ?int $actorId): void
    {
        $state = ['status' => 0, 'active_order_id' => null, 'device_package_id' => null, 'model_id' => 1,
            'availability_source_type' => null, 'availability_source_id' => null];
        foreach ([[$first, $firstReceipt, 'first'], [$second, $secondReceipt, 'second']] as [$device, $receipt, $prefix]) {
            $baseline = $plan[$prefix.'_baseline'];
            $baseline->before_state = $state;
            $baseline->after_state = $state;
            $baseline->previous_operation_id = null;
            $baseline->created_at = $baseline->created_at->min($receipt->created_at);
            $baseline->save();
            $received = $plan[$prefix.'_receipt'] ?? new DeviceStatusOperation(['actor_id' => $actorId]);
            $received->forceFill([
                'device_id' => $device->id, 'operation_type' => 'receipt',
                'source_type' => $receipt->getMorphClass(), 'source_id' => $receipt->id,
                'operation_key' => self::HISTORY_KEY.':receipt', 'created_at' => $receipt->created_at,
                'cancelled_at' => null, 'cancelled_by' => null, 'cancellation_reason' => null,
            ]);
            $receivedState = array_replace($state, ['status' => 1, 'device_package_id' => $device->device_package_id,
                'availability_source_type' => $receipt->getMorphClass(), 'availability_source_id' => $receipt->id]);
            $this->link($received, $device, $baseline, $receivedState);
            $previous = $received;
            if ($prefix === 'first') {
                $cancelledReservation = $plan['cancelled_reservation'];
                $this->link($cancelledReservation, $device, $received,
                    array_replace($receivedState, ['status' => 2, 'active_order_id' => 1364]));
                $this->link($plan['cancelled_sale'], $device, $cancelledReservation,
                    array_replace($cancelledReservation->after_state, ['status' => 3]));
                $confirmation = $plan['confirmation'];
                $confirmedState = array_replace($receivedState, ['availability_source_type' => $confirmation->source_type,
                    'availability_source_id' => $confirmation->source_id]);
                $this->link($confirmation, $device, $received, $confirmedState);
                $previous = $confirmation;
            }
            $reservation = $plan[$prefix.'_reservation'];
            $this->link($reservation, $device, $previous,
                array_replace($previous->after_state, ['status' => 2, 'active_order_id' => $device->active_order_id]));
            $sale = $plan[$prefix.'_sale'];
            $this->link($sale, $device, $reservation, array_replace($reservation->after_state, ['status' => 3]));
            $device->forceFill(['current_status_operation_id' => $sale->id])->saveQuietly();
            $device->unsetRelations();
        }
        foreach ($plan['legacy_items'] as $item) {
            $item->devices()->updateExistingPivot($second->id, ['device_id' => $first->id]);
        }
        DeviceStatusOperation::query()->whereKey($plan['remove_ids'])->update(['previous_operation_id' => null]);
        DeviceStatusOperation::query()->whereKey($plan['remove_ids'])->delete();
    }

    /** @param array<string, mixed> $after */
    private function link(DeviceStatusOperation $operation, Device $device, DeviceStatusOperation $previous, array $after): void
    {
        $this->ensure($operation->created_at->gte($previous->created_at), 'Нарушена последовательность дат истории.');
        $operation->forceFill(['device_id' => $device->id, 'previous_operation_id' => $previous->id,
            'before_state' => $previous->after_state, 'after_state' => $after])->save();
    }

    private function assertCorrected(Receipt $first, Receipt $second, Device $firstDevice, Device $secondDevice): void
    {
        $this->ensure((int) $first->amount === 720 && (int) $second->amount === 1140
            && $first->devices()->count() === 720 && $second->devices()->count() === 1140
            && $firstDevice->receipts()->pluck('receipts.id')->all() === [324]
            && $secondDevice->receipts()->pluck('receipts.id')->all() === [331]
            && in_array($firstDevice->id, $first->activeDeviceIds(), true)
            && ! in_array($secondDevice->id, $first->activeDeviceIds(), true)
            && in_array($secondDevice->id, $second->activeDeviceIds(), true),
            'Связи и количества приходов не соответствуют результату исправления.');
    }

    private function assertHistory(Device $device, Receipt $receipt): void
    {
        /** @var Collection<int, DeviceStatusOperation> $history */
        $history = $device->statusOperations()->get()->keyBy('id');
        $received = $this->one($history->where('operation_type', 'receipt'));
        $this->ensure((int) $received->source_id === $receipt->id && $received->source_type === $receipt->getMorphClass()
            && $received->cancelled_at === null && $received->created_at->equalTo($receipt->created_at),
            'История прихода не соответствует исходному документу.');
        $current = $history->get($device->current_status_operation_id);
        $this->ensure($current?->operation_type === 'sale' && $current->cancelled_at === null
            && ($current->after_state['status'] ?? null) === $device->status->value
            && ($current->after_state['active_order_id'] ?? null) === $device->active_order_id
            && ($current->after_state['device_package_id'] ?? null) === $device->device_package_id,
            'Текущее состояние устройства не соответствует последней продаже.');
        $visited = [];
        while ($current !== null) {
            $this->ensure(! in_array($current->id, $visited, true), 'Обнаружен цикл истории.');
            $visited[] = $current->id;
            $current = $history->get($current->previous_operation_id);
        }
        $this->ensure($history->whereNull('cancelled_at')->keys()->diff($visited)->isEmpty(),
            'Активная операция отсутствует в цепочке истории.');
        foreach ($history as $operation) {
            $this->ensure(! in_array($operation->operation_type, ['placement', 'receipt_correction', 'release'], true),
                'Осталась лишняя операция исправления.');
            if ($operation->previous_operation_id !== null) {
                $previous = $history->get($operation->previous_operation_id);
                $this->ensure($previous !== null && $operation->before_state === $previous->after_state
                    && $operation->created_at->gte($previous->created_at), 'Нарушена цепочка состояний истории.');
            }
        }
    }

    private function ensure(bool $condition, string $message): void
    {
        if (! $condition) {
            throw ValidationException::withMessages(['correction' => $message]);
        }
    }

    public function asCommand(Command $command): int
    {
        $actor = $command->option('actor');
        if ($actor !== null && (! ctype_digit((string) $actor) || (int) $actor < 1)) {
            $command->error('--actor must be a positive user ID.');

            return Command::FAILURE;
        }
        try {
            $result = $this->handle((bool) $command->option('apply'), $actor === null ? null : (int) $actor);
        } catch (ValidationException $exception) {
            $command->error($exception->getMessage());

            return Command::FAILURE;
        }
        $command->line(json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
        if ($result['status'] === 'preview') {
            $command->info('Preview only. Use --apply to save this correction.');
        }

        return Command::SUCCESS;
    }
}
