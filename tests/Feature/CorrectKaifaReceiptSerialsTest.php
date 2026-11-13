<?php

use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Modules\Inventory\Actions\CalculateWarehouseBalanceFromDate;
use Modules\Inventory\Actions\CorrectKaifaReceiptSerials;
use Modules\Inventory\Actions\RemoveKaifaCorrectionHistory;
use Modules\Inventory\Models\OutFlow;
use Modules\Inventory\Models\Receipt;
use Modules\Inventory\Models\Warehouse;
use Modules\Inventory\Models\WarehouseBalance;
use Modules\Trade\Database\Factories\GoodFactory;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Enums\OrderStatusesEnum;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\DevicePackage;
use Modules\Trade\Models\DeviceStatusOperation;
use Modules\Trade\Models\Order;
use Modules\Trade\Models\OrderItem;
use Modules\Trade\Models\StockConfirmation;
use Modules\Trade\Models\StockConfirmationDevice;
use Modules\Trade\Services\DeviceHistoryService;
use Modules\Trade\Services\DeviceStatusService;

require_once __DIR__.'/../../Modules/Mobile/tests/Feature/Helpers.php';

beforeEach(function (): void {
    Storage::fake('local');
    mobileCurrency();
    $this->actingAs(mobileUser('director'));
    $good = GoodFactory::new()->make(['units_per_package' => 12]);
    $good->id = 1;
    $good->save();
    Warehouse::factory()->create(['id' => 2]);
    $this->statuses = app(DeviceStatusService::class);
    $this->firstPackage = DevicePackage::create(['barcode' => 'C11A01720018451', 'model_id' => 1]);
    $this->secondPackage = DevicePackage::create(['barcode' => 'C11A01720018519', 'model_id' => 1]);
    $this->firstReceipt = Receipt::withoutEvents(fn () => Receipt::factory()->create([
        'id' => 324, 'date' => '2026-10-24', 'created_at' => '2026-10-24 11:29:56', 'warehouse_id' => 2, 'item_id' => 1, 'amount' => 720,
    ]));
    $this->secondReceipt = Receipt::withoutEvents(fn () => Receipt::factory()->create([
        'id' => 331, 'date' => '2026-10-31', 'created_at' => '2026-10-31 09:33:12', 'warehouse_id' => 2, 'item_id' => 1, 'amount' => 1139,
    ]));

    foreach ([$this->firstReceipt, $this->secondReceipt] as $receipt) {
        $count = $receipt->id === 324 ? 719 : 1139;
        $package = $receipt->id === 324 ? $this->firstPackage : $this->secondPackage;
        $rows = [];
        for ($index = 0; $index < $count; $index++) {
            $barcode = 'fixture-'.$receipt->id.'-'.$index;
            $rows[] = ['factory_number' => $barcode, 'barcode' => $barcode, 'model_id' => 1,
                'status' => 1, 'device_package_id' => $index < 11 ? $package->id : null];
        }
        Device::query()->insert($rows);
        $receipt->devices()->attach(Device::query()->where('barcode', 'like', 'fixture-'.$receipt->id.'-%')->pluck('id'));
    }

    $this->firstDevice = Device::factory()->create([
        'model_id' => 1, 'factory_number' => '021260456968', 'barcode' => '021260456968',
        'device_package_id' => $this->firstPackage->id,
    ]);
    $this->secondDevice = Device::factory()->create([
        'model_id' => 1, 'factory_number' => '021260457968', 'barcode' => '021260457968',
        'device_package_id' => $this->firstPackage->id,
    ]);
    $this->wrongReceiptOperation = $this->statuses->receive($this->secondDevice, $this->firstReceipt, 'original-receipt');
    $this->firstReceipt->devices()->attach($this->secondDevice);
    $this->firstOrder = Order::withoutEvents(fn () => Order::unguarded(fn () => Order::create([
        'id' => 1364, 'date' => '2026-10-26', 'warehouse_id' => 2, 'status' => OrderStatusesEnum::COMPLETED,
    ])));
    $this->secondOrder = Order::withoutEvents(fn () => Order::unguarded(fn () => Order::create([
        'id' => 1386, 'date' => '2026-10-31', 'warehouse_id' => 2, 'status' => OrderStatusesEnum::COMPLETED,
    ])));
    $this->statuses->reserve($this->secondDevice, $this->firstOrder, 'wrong-reservation');
    $this->statuses->sell($this->secondDevice, $this->firstOrder, 'wrong-sale');
    $this->statuses->moveToPackage($this->secondDevice, $this->secondPackage->id, 'import-placement');
    $this->statuses->detachFromOrder($this->firstOrder, [$this->secondDevice->id]);
    $this->confirmation = StockConfirmation::factory()->create(['id' => 328]);
    $confirmationOperation = $this->statuses->confirm($this->firstDevice, $this->confirmation, 'availability');
    StockConfirmationDevice::create([
        'stock_confirmation_id' => $this->confirmation->id, 'device_id' => $this->firstDevice->id,
        'device_status_operation_id' => $confirmationOperation->id,
        'snapshot' => ['device_id' => $this->firstDevice->id, 'status' => 1],
    ]);

    foreach ([[$this->firstDevice, $this->firstOrder], [$this->secondDevice, $this->secondOrder]] as [$device, $order]) {
        $item = OrderItem::withoutEvents(fn () => OrderItem::create([
            'order_id' => $order->id, 'item_id' => 1, 'warehouse_id' => 2, 'amount' => 1, 'price' => 1000,
        ]));
        $item->devices()->attach($device);
        $this->statuses->reserve($device, $order, 'reservation');
        $this->statuses->sell($device, $order, 'sale');
    }
    OutFlow::withoutEvents(fn () => OutFlow::create([
        'date' => '2026-10-31', 'warehouse_id' => 2, 'item_id' => 1, 'amount' => 1841,
    ]));
    CalculateWarehouseBalanceFromDate::run('2026-10-24');
});

it('previews the blocked correction without changing any records', function (): void {
    expect(fn () => $this->statuses->cancelSource($this->firstReceipt, [$this->secondDevice->id]))
        ->toThrow(ValidationException::class, 'сначала отмените последующее действие');
    $history = DeviceStatusOperation::query()->orderBy('id')->get()->toArray();
    $result = app(CorrectKaifaReceiptSerials::class)->handle();

    expect($result['status'])->toBe('preview')
        ->and($this->secondReceipt->fresh()->amount)->toBe(1139)
        ->and(DeviceStatusOperation::query()->orderBy('id')->get()->toArray())->toBe($history)
        ->and((float) WarehouseBalance::query()->latest('date')->value('amount'))->toBe(16.0);
});

it('corrects both receipts and history while preserving sales and packages', function (int $amount): void {
    $this->secondReceipt->updateQuietly(['amount' => $amount]);
    $history = DeviceStatusOperation::query()->orderBy('id')->get()->keyBy('id');
    $orders = Order::query()->get()->toArray();
    $items = OrderItem::query()->get()->toArray();

    $result = app(CorrectKaifaReceiptSerials::class)->handle(apply: true);

    expect($result['status'])->toBe('applied')
        ->and($this->firstReceipt->fresh()->amount)->toBe(720)
        ->and($this->secondReceipt->fresh()->amount)->toBe(1140)
        ->and($this->firstReceipt->devices()->count())->toBe(720)
        ->and($this->secondReceipt->devices()->count())->toBe(1140)
        ->and($this->firstReceipt->activeDeviceIds())->toContain($this->firstDevice->id)->not->toContain($this->secondDevice->id)
        ->and($this->secondReceipt->activeDeviceIds())->toContain($this->secondDevice->id)
        ->and(Order::query()->get()->toArray())->toBe($orders)
        ->and(OrderItem::query()->get()->toArray())->toBe($items)
        ->and((float) WarehouseBalance::query()->latest('date')->value('amount'))->toBe(17.0);

    $backup = json_decode(Storage::disk('local')->get($result['backup']), true, flags: JSON_THROW_ON_ERROR);
    expect($backup['operations'])->toBe($history->values()->toArray())
        ->and($this->wrongReceiptOperation->fresh()->device_id)->toBe($this->firstDevice->id)
        ->and($this->wrongReceiptOperation->fresh()->cancelled_at)->toBeNull()
        ->and(DeviceStatusOperation::query()->where('operation_type', 'placement')->exists())->toBeFalse()
        ->and(DeviceStatusOperation::query()->where('operation_type', 'receipt_correction')->exists())->toBeFalse();

    foreach ([[$this->firstDevice, $this->firstReceipt, $this->firstOrder, $this->firstPackage],
        [$this->secondDevice, $this->secondReceipt, $this->secondOrder, $this->secondPackage]] as [$device, $receipt, $order, $package]) {
        $device = $this->statuses->rebuild($device);
        expect($device->status)->toBe(DeviceStatusEnum::Sold)
            ->and($device->active_order_id)->toBe($order->id)
            ->and($device->device_package_id)->toBe($package->id)
            ->and($device->currentStatusOperation->operation_type)->toBe('sale');
        $receiptOperation = $device->statusOperations()->where('operation_type', 'receipt')->sole();
        expect($receiptOperation->source_id)->toBe($receipt->id)
            ->and($receiptOperation->created_at->equalTo($receipt->created_at))->toBeTrue();
        $timeline = app(DeviceHistoryService::class)->timeline($device);
        expect($timeline->first()['type'])->toBe('sale');
        foreach ($device->statusOperations()->with('previousOperation')->get() as $operation) {
            if ($operation->previousOperation !== null) {
                expect($operation->before_state)->toBe($operation->previousOperation->after_state)
                    ->and($operation->device_id)->toBe($operation->previousOperation->device_id)
                    ->and($operation->created_at->gte($operation->previousOperation->created_at))->toBeTrue();
            }
        }
        expect(fn () => $this->statuses->cancelSource($receipt, [$device->id]))->toThrow(ValidationException::class);
    }

    $after = DeviceStatusOperation::query()->orderBy('id')->get()->toArray();
    expect(app(CorrectKaifaReceiptSerials::class)->handle(apply: true)['status'])->toBe('already_applied')
        ->and(DeviceStatusOperation::query()->orderBy('id')->get()->toArray())->toBe($after)
        ->and($this->secondReceipt->fresh()->amount)->toBe(1140);
})->with([1139, 1140]);

it('keeps corrected receipt provenance when a later order is detached', function (): void {
    app(CorrectKaifaReceiptSerials::class)->handle(apply: true);
    $this->statuses->detachFromOrder($this->secondOrder, [$this->secondDevice->id]);
    $device = $this->statuses->rebuild($this->secondDevice);
    expect($device->status)->toBe(DeviceStatusEnum::InStock)
        ->and($device->active_order_id)->toBeNull()
        ->and($device->currentStatusOperation->after_state['availability_source_id'])->toBe(331);
});

it('refuses unexpected data without partially correcting anything', function (string $change): void {
    match ($change) {
        'amount' => $this->secondReceipt->updateQuietly(['amount' => 1141]),
        'package' => $this->firstDevice->updateQuietly(['device_package_id' => $this->secondPackage->id]),
        'status' => $this->firstDevice->updateQuietly(['status' => DeviceStatusEnum::InStock]),
        'missing link' => $this->firstReceipt->devices()->detach($this->secondDevice),
        'receipt date' => $this->firstReceipt->updateQuietly(['date' => '2026-10-25']),
        'deleted receipt' => $this->firstReceipt->deleteQuietly(),
        'order status' => $this->firstOrder->updateQuietly(['status' => OrderStatusesEnum::PROCESSING]),
        'later operation' => $this->statuses->adjust($this->firstDevice, DeviceStatusEnum::Sold, $this->firstDevice, 'later-adjustment'),
    };
    $history = DeviceStatusOperation::query()->orderBy('id')->get()->toArray();
    expect(fn () => app(CorrectKaifaReceiptSerials::class)->handle(apply: true))->toThrow(ValidationException::class);
    expect(DeviceStatusOperation::query()->orderBy('id')->get()->toArray())->toBe($history)
        ->and($this->firstReceipt->devices()->whereKey($this->firstDevice->id)->exists())->toBeFalse();
})->with(['amount', 'package', 'status', 'missing link', 'receipt date', 'deleted receipt', 'order status', 'later operation']);

it('rolls back the correction if balance recalculation fails', function (): void {
    $history = DeviceStatusOperation::query()->orderBy('id')->get()->toArray();
    $this->mock(CalculateWarehouseBalanceFromDate::class)->shouldReceive('handle')->once()
        ->andThrow(new RuntimeException('recalculation failed'));

    expect(fn () => app(CorrectKaifaReceiptSerials::class)->handle(apply: true))->toThrow(RuntimeException::class, 'recalculation failed');
    expect($this->secondReceipt->fresh()->amount)->toBe(1139)
        ->and($this->firstReceipt->devices()->whereKey($this->secondDevice->id)->exists())->toBeTrue()
        ->and(DeviceStatusOperation::query()->orderBy('id')->get()->toArray())->toBe($history);
});

it('requires apply on the command and records the selected actor', function (): void {
    $this->artisan('inventory:correct-kaifa-receipt-serials')->assertSuccessful();
    expect($this->secondReceipt->fresh()->amount)->toBe(1139);
    $actor = mobileUser('director');
    $this->artisan('inventory:correct-kaifa-receipt-serials', ['--apply' => true, '--actor' => $actor->id])->assertSuccessful();
    expect($this->secondReceipt->fresh()->amount)->toBe(1140)
        ->and(json_decode(Storage::disk('local')->get(Storage::disk('local')->allFiles('corrections')[0]), true)['actor_id'])->toBe($actor->id);
});

it('refuses an invalid command actor without writing history', function (): void {
    $history = DeviceStatusOperation::query()->orderBy('id')->get()->toArray();
    $this->artisan('inventory:correct-kaifa-receipt-serials', ['--apply' => true, '--actor' => 'invalid'])->assertFailed();
    $this->artisan('inventory:correct-kaifa-receipt-serials', ['--apply' => true, '--actor' => 999999])->assertFailed();
    expect(DeviceStatusOperation::query()->orderBy('id')->get()->toArray())->toBe($history);
});

it('rejects a partially cancelled correction instead of applying it again', function (): void {
    app(CorrectKaifaReceiptSerials::class)->handle(apply: true);
    $this->firstDevice->fresh()->currentStatusOperation->update(['cancelled_at' => now()]);
    $history = DeviceStatusOperation::query()->orderBy('id')->get()->toArray();
    expect(fn () => app(CorrectKaifaReceiptSerials::class)->handle(apply: true))->toThrow(ValidationException::class);
    expect(DeviceStatusOperation::query()->orderBy('id')->get()->toArray())->toBe($history)
        ->and($this->secondReceipt->fresh()->amount)->toBe(1140);
});

it('replaces the earlier appended correction with chronological history and fixes archived sale links', function (): void {
    $this->firstReceipt->updateQuietly(['note' => "Исходное примечание: приход сохранён.\n[kaifa-receipts-324-331-v1] Исправлены приходы номеров. Продажи сохранены."]);
    $archivedItem = OrderItem::withoutEvents(fn () => OrderItem::create([
        'order_id' => 1364, 'item_id' => 1, 'warehouse_id' => 2, 'amount' => 1, 'price' => 1000,
    ]));
    $archivedItem->devices()->attach($this->secondDevice);
    $archivedItem->deleteQuietly();
    $this->wrongReceiptOperation->update([
        'cancelled_at' => now(), 'cancellation_reason' => 'kaifa-receipts-324-331-v1',
    ]);
    $this->firstReceipt->devices()->detach($this->secondDevice);
    $this->firstReceipt->devices()->attach($this->firstDevice);
    $this->secondReceipt->devices()->attach($this->secondDevice);
    $this->secondReceipt->updateQuietly(['amount' => 1140]);
    $appendedIds = [];
    foreach ([[$this->firstDevice, $this->firstReceipt], [$this->secondDevice, $this->secondReceipt]] as [$device, $receipt]) {
        $previous = $device->fresh()->currentStatusOperation;
        $state = array_replace($previous->after_state, [
            'availability_source_type' => $receipt->getMorphClass(), 'availability_source_id' => $receipt->id,
        ]);
        foreach (['receipt', 'audit'] as $suffix) {
            $source = $suffix === 'receipt' ? $receipt : $device;
            $operation = DeviceStatusOperation::create([
                'device_id' => $device->id, 'operation_type' => $suffix === 'receipt' ? 'receipt' : 'receipt_correction',
                'source_type' => $source->getMorphClass(), 'source_id' => $source->id,
                'operation_key' => 'kaifa-receipts-324-331-v1:'.$suffix,
                'previous_operation_id' => $previous->id, 'before_state' => $previous->after_state, 'after_state' => $state,
            ]);
            $previous = $operation;
            $appendedIds[] = $operation->id;
        }
        $device->forceFill(['current_status_operation_id' => $previous->id])->saveQuietly();
    }
    $original = DeviceStatusOperation::query()->orderBy('id')->get()->toArray();
    $result = app(CorrectKaifaReceiptSerials::class)->handle(apply: true);
    $backup = json_decode(Storage::disk('local')->get($result['backup']), true, flags: JSON_THROW_ON_ERROR);

    expect($backup['operations'])->toBe($original)
        ->and($this->firstReceipt->fresh()->note)->toStartWith('Исходное примечание: приход сохранён.')
        ->not->toContain('kaifa-receipts-324-331-v1')
        ->and(DeviceStatusOperation::query()->whereIn('id', $appendedIds)->count())->toBe(1)
        ->and($this->firstDevice->fresh()->currentStatusOperation->operation_type)->toBe('sale')
        ->and($this->secondDevice->fresh()->currentStatusOperation->operation_type)->toBe('sale')
        ->and($archivedItem->devices()->pluck('devices.id')->all())->toBe([$this->firstDevice->id])
        ->and($this->secondDevice->fresh()->status)->toBe(DeviceStatusEnum::Sold)
        ->and($this->secondReceipt->fresh()->amount)->toBe(1140);
    $timeline = app(DeviceHistoryService::class)->timeline($this->secondDevice->fresh());
    expect($timeline->pluck('type')->all())->toBe(['sale', 'reservation', 'receipt', 'legacy_baseline'])
        ->and($timeline->where('type', 'receipt')->sole()['at']->equalTo($this->secondReceipt->created_at))->toBeTrue();
    $this->statuses->cancelSource($this->secondOrder, [$this->secondDevice->id]);
    expect($this->secondDevice->fresh()->status)->toBe(DeviceStatusEnum::InStock)
        ->and($this->secondDevice->fresh()->currentStatusOperation->source_id)->toBe(331);
});

it('does not rewrite anything when the history backup cannot be saved', function (): void {
    $history = DeviceStatusOperation::query()->orderBy('id')->get()->toArray();
    Storage::shouldReceive('disk')->with('local')->once()->andReturnSelf();
    Storage::shouldReceive('put')->once()->andReturnFalse();
    expect(fn () => app(CorrectKaifaReceiptSerials::class)->handle(apply: true))->toThrow(ValidationException::class, 'резервную копию');
    expect(DeviceStatusOperation::query()->orderBy('id')->get()->toArray())->toBe($history);
});

it('removes the four unwanted rows and retains a valid receipt reservation sale chain', function (): void {
    app(CorrectKaifaReceiptSerials::class)->handle(apply: true);
    $otherHistory = $this->secondDevice->statusOperations()->orderBy('id')->get()->toArray();
    $history = $this->firstDevice->statusOperations()->orderBy('id')->get()->toArray();
    $balances = WarehouseBalance::query()->orderBy('id')->get()->toArray();
    $orders = Order::query()->orderBy('id')->get()->toArray();
    $result = app(RemoveKaifaCorrectionHistory::class)->handle(apply: true);

    expect($result['status'])->toBe('applied')
        ->and(app(DeviceHistoryService::class)->timeline($this->firstDevice->fresh())->pluck('type')->all())
        ->toBe(['sale', 'reservation', 'receipt'])
        ->and($this->secondDevice->statusOperations()->orderBy('id')->get()->toArray())->toBe($otherHistory)
        ->and(WarehouseBalance::query()->orderBy('id')->get()->toArray())->toBe($balances)
        ->and(Order::query()->orderBy('id')->get()->toArray())->toBe($orders)
        ->and($this->confirmation->fresh()->cancelled_at)->not->toBeNull()
        ->and($this->confirmation->devices()->count())->toBe(0)
        ->and(json_decode(Storage::disk('local')->get($result['backup']), true)['operations'])->toBe($history);
    $device = $this->statuses->rebuild($this->firstDevice);
    expect($device->status)->toBe(DeviceStatusEnum::Sold)
        ->and($device->active_order_id)->toBe(1364)
        ->and($device->currentStatusOperation->after_state['availability_source_id'])->toBe(324);
    $receipt = $device->statusOperations()->where('operation_type', 'receipt')->sole();
    expect($receipt->previous_operation_id)->toBeNull();
    $files = Storage::disk('local')->allFiles('corrections');
    expect(app(RemoveKaifaCorrectionHistory::class)->handle(apply: true)['status'])->toBe('already_applied')
        ->and(Storage::disk('local')->allFiles('corrections'))->toBe($files)
        ->and(app(CorrectKaifaReceiptSerials::class)->handle()['status'])->toBe('already_applied');
    $this->statuses->cancelSource($this->firstOrder, [$device->id]);
    expect($device->fresh()->status)->toBe(DeviceStatusEnum::InStock)
        ->and($device->fresh()->current_status_operation_id)->toBe($receipt->id);
});

it('previews removal without changing history or the confirmation', function (): void {
    app(CorrectKaifaReceiptSerials::class)->handle(apply: true);
    $history = DeviceStatusOperation::query()->orderBy('id')->get()->toArray();
    $files = Storage::disk('local')->allFiles('corrections');
    $this->artisan('inventory:clean-kaifa-device-history')->assertSuccessful();
    expect(DeviceStatusOperation::query()->orderBy('id')->get()->toArray())->toBe($history)
        ->and($this->confirmation->fresh()->cancelled_at)->toBeNull()
        ->and(Storage::disk('local')->allFiles('corrections'))->toBe($files);
});

it('refuses cleanup when another operation has changed the device', function (): void {
    app(CorrectKaifaReceiptSerials::class)->handle(apply: true);
    $this->statuses->adjust($this->firstDevice, DeviceStatusEnum::Sold, $this->firstDevice, 'another-operation');
    $history = DeviceStatusOperation::query()->orderBy('id')->get()->toArray();
    expect(fn () => app(RemoveKaifaCorrectionHistory::class)->handle(apply: true))->toThrow(ValidationException::class);
    expect(DeviceStatusOperation::query()->orderBy('id')->get()->toArray())->toBe($history);
});

it('does not remove history unless its recovery copy is saved', function (): void {
    app(CorrectKaifaReceiptSerials::class)->handle(apply: true);
    $history = DeviceStatusOperation::query()->orderBy('id')->get()->toArray();
    Storage::shouldReceive('disk')->with('local')->once()->andReturnSelf();
    Storage::shouldReceive('put')->once()->andReturnFalse();
    expect(fn () => app(RemoveKaifaCorrectionHistory::class)->handle(apply: true))->toThrow(ValidationException::class);
    expect(DeviceStatusOperation::query()->orderBy('id')->get()->toArray())->toBe($history)
        ->and($this->confirmation->fresh()->devices()->count())->toBe(1);
});
