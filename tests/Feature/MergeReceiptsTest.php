<?php

use App\Models\User;
use Filament\Actions\BulkAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Modules\Cash\Models\Currency;
use Modules\Inventory\Actions\CalculateWarehouseBalanceFromDate;
use Modules\Inventory\Actions\MergeReceipts;
use Modules\Inventory\Filament\Resources\ReceiptResource\Pages\ListReceipts;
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
use Modules\Trade\Services\DeviceStatusService;

beforeEach(function (): void {
    $currency = new Currency(['name' => 'UZS', 'code' => 'UZS']);
    $currency->id = Currency::UZS_ID;
    $currency->save();
    Filament::setCurrentPanel('trade');
    $this->actingAs(User::factory()->create());
    $this->deniedAbility = null;
    $this->deniedReceiptId = null;
    Gate::before(function (User $user, string $ability, array $arguments): bool {
        return $ability !== $this->deniedAbility
            || ($this->deniedReceiptId !== null && ($arguments[0]->id ?? null) !== $this->deniedReceiptId);
    });
    $this->warehouse = Warehouse::factory()->create();
    $this->good = GoodFactory::new()->create();
    $this->receiptAttributes = [
        'warehouse_id' => $this->warehouse->id,
        'item_id' => $this->good->id,
        'date' => '2026-09-01',
        'amount' => 3,
        'cost' => 1000,
        'note' => null,
    ];
});

it('exposes merging as a standalone toolbar bulk action that appears on selection', function (): void {
    $component = Livewire::test(ListReceipts::class);
    /** @var BulkAction $action */
    $action = collect($component->instance()->getTable()->getToolbarActions())
        ->first(fn ($action): bool => $action instanceof BulkAction && $action->getName() === 'merge');

    expect($action)->toBeInstanceOf(BulkAction::class)
        ->and($action->getLabel())->toBe('Объединить')
        ->and($action->getExtraAttributes()['x-show'])->toBe('getSelectedRecordsCount()')
        ->and($action->isConfirmationRequired())->toBeTrue();
});

it('merges selected receipts and notes without changing stock or unselected receipts', function (): void {
    $first = Receipt::factory()->create([...$this->receiptAttributes, 'note' => 'First']);
    $second = Receipt::factory()->create([...$this->receiptAttributes, 'amount' => 5, 'note' => 'Second']);
    $unselected = Receipt::factory()->create($this->receiptAttributes);

    Livewire::test(ListReceipts::class)
        ->selectTableRecords([$second, $first])
        ->callAction(TestAction::make('merge')->table()->bulk())
        ->assertHasNoActionErrors()
        ->assertNotified('Приходы объединены')
        ->assertDispatched('deselectAllTableRecords')
        ->assertCanSeeTableRecords([$first, $unselected])
        ->assertCanNotSeeTableRecords([$second]);

    expect($first->fresh()->amount)->toBe(8)
        ->and($first->fresh()->note)->toBe("First\nSecond")
        ->and($second->fresh()->trashed())->toBeTrue()
        ->and($second->fresh()->amount)->toBe(0)
        ->and($unselected->fresh()->amount)->toBe(3)
        ->and((float) WarehouseBalance::query()->sole()->amount)->toBe(11.0);
});

it('keeps receipt notes compact while exposing the full note in a tooltip', function (?string $note, ?string $display): void {
    $receipt = Receipt::factory()->create([...$this->receiptAttributes, 'note' => $note]);
    $column = Livewire::test(ListReceipts::class)->instance()->getTable()->getColumn('note');
    $column->record($receipt);

    expect($column->formatState($column->getState()))->toBe($display)
        ->and($column->getTooltip($column->getState()))->toBe(filled($note) ? $note : null)
        ->and($column->canWrap())->toBeFalse();
})->with([
    'long Cyrillic note' => [str_repeat('я', 60), str_repeat('я', 50).'...'],
    'short note' => ['Короткое примечание', 'Короткое примечание'],
    'exact limit' => [str_repeat('a', 50), str_repeat('a', 50)],
    'empty note' => ['', null],
    'missing note' => [null, null],
]);

it('rejects incompatible receipts without partially merging them', function (string $attribute): void {
    $first = Receipt::factory()->create($this->receiptAttributes);
    $compatible = Receipt::factory()->create($this->receiptAttributes);
    $value = match ($attribute) {
        'item_id' => GoodFactory::new()->create()->id,
        'warehouse_id' => Warehouse::factory()->create()->id,
        'date' => '2026-09-02',
        'cost' => 1200,
        'unknown_cost' => null,
    };
    $different = Receipt::factory()->create([
        ...$this->receiptAttributes,
        $attribute === 'unknown_cost' ? 'cost' : $attribute => $value,
    ]);

    Livewire::test(ListReceipts::class)
        ->selectTableRecords([$first, $compatible, $different])
        ->callAction(TestAction::make('merge')->table()->bulk())
        ->assertNotified('Можно объединить только приходы одного товара с одинаковыми складом, датой и ценой.');

    expect(Receipt::query()->count())->toBe(3)
        ->and(Receipt::query()->sum('amount'))->toBe(9);
})->with(['item_id', 'warehouse_id', 'date', 'cost', 'unknown_cost']);

it('rejects fewer than two receipts', function (int $count): void {
    $receipts = Receipt::factory()->count($count)->create($this->receiptAttributes);

    expect(fn () => MergeReceipts::run($receipts))->toThrow(ValidationException::class)
        ->and(Receipt::query()->count())->toBe($count);
})->with([0, 1]);

it('rejects stale selections containing a deleted receipt', function (): void {
    $receipts = Receipt::factory()->count(2)->create($this->receiptAttributes);
    $receipts->last()->delete();

    expect(fn () => MergeReceipts::run($receipts))->toThrow(ValidationException::class)
        ->and($receipts->first()->fresh()->amount)->toBe(3);
});

it('uses locked current amounts instead of stale selected records', function (): void {
    $receipts = Receipt::factory()->count(2)->create($this->receiptAttributes);
    $receipts->last()->fresh()->update(['amount' => 7]);

    $merged = MergeReceipts::run($receipts);

    expect($merged->amount)->toBe(10)
        ->and((float) WarehouseBalance::query()->sole()->amount)->toBe(10.0);
});

it('requires update and delete permissions for every selected receipt', function (string $ability): void {
    $receipts = Receipt::factory()->count(2)->create($this->receiptAttributes);
    $this->deniedAbility = $ability;
    $this->deniedReceiptId = $receipts->last()->id;

    expect(fn () => MergeReceipts::run($receipts))->toThrow(AuthorizationException::class)
        ->and(Receipt::query()->count())->toBe(2)
        ->and(Receipt::query()->sum('amount'))->toBe(6);
})->with(['update', 'delete']);

it('hides the merge action without the required permission', function (string $ability): void {
    $this->deniedAbility = $ability;

    Livewire::test(ListReceipts::class)
        ->assertActionHidden(TestAction::make('merge')->table()->bulk());
})->with(['Update:Receipt', 'Delete:Receipt']);

it('retains serial history and package placement through merge deletion and restoration', function (): void {
    $receipts = Receipt::factory()->count(2)->create([...$this->receiptAttributes, 'cost' => null]);
    $package = DevicePackage::query()->create(['model_id' => $this->good->id, 'barcode' => 'C-MERGE']);
    $devices = Device::factory()->count(2)->create(['model_id' => $this->good->id]);
    $statuses = app(DeviceStatusService::class);

    foreach ($receipts as $index => $receipt) {
        $statuses->receive($devices[$index], $receipt, 'receive', $package->id, true);
        $receipt->devices()->attach($devices[$index]);
    }

    $operationIds = $devices->map(fn (Device $device): int => $device->fresh()->current_status_operation_id)->all();
    $merged = MergeReceipts::run($receipts);

    expect($merged->activeDeviceIds())->toBe($devices->modelKeys())
        ->and($merged->statusOperations()->count())->toBe(2)
        ->and($receipts->last()->devices()->count())->toBe(0)
        ->and(DeviceStatusOperation::query()->count())->toBe(4)
        ->and($devices->map(fn (Device $device): int => $device->fresh()->current_status_operation_id)->all())->toBe($operationIds);

    foreach ($devices as $device) {
        expect($device->fresh()->status)->toBe(DeviceStatusEnum::InStock)
            ->and($device->fresh()->device_package_id)->toBe($package->id)
            ->and($device->fresh()->currentStatusOperation->after_state['availability_source_id'])->toBe($merged->id);
    }

    $merged->delete();
    expect(Device::query()->where('status', DeviceStatusEnum::Pending)->count())->toBe(2)
        ->and(WarehouseBalance::query()->count())->toBe(0);

    $merged->restore();
    expect(Device::query()->where('status', DeviceStatusEnum::InStock)->where('device_package_id', $package->id)->count())->toBe(2)
        ->and((float) WarehouseBalance::query()->sole()->amount)->toBe(6.0);

    $receipts->last()->restore();
    expect((float) WarehouseBalance::query()->sole()->amount)->toBe(6.0);
});

it('preserves later reservations and their receipt references when merging', function (): void {
    $receipts = Receipt::factory()->count(2)->create($this->receiptAttributes);
    $device = Device::factory()->create(['model_id' => $this->good->id]);
    $statuses = app(DeviceStatusService::class);
    $statuses->receive($device, $receipts->last(), 'receive');
    $receipts->last()->devices()->attach($device);
    $order = Order::query()->create(['date' => '2026-09-01', 'warehouse_id' => $this->warehouse->id, 'status' => OrderStatusesEnum::PROCESSING]);
    $reservation = $statuses->reserve($device, $order, 'reserve');

    $merged = MergeReceipts::run($receipts);

    expect($device->fresh()->status)->toBe(DeviceStatusEnum::Reserved)
        ->and($device->fresh()->active_order_id)->toBe($order->id)
        ->and($device->fresh()->current_status_operation_id)->toBe($reservation->id)
        ->and($reservation->fresh()->before_state['availability_source_id'])->toBe($merged->id)
        ->and($reservation->fresh()->after_state['availability_source_id'])->toBe($merged->id)
        ->and(fn () => $merged->delete())->toThrow(ValidationException::class);

    $statuses->cancelSource($order);
    $merged->delete();
    expect($device->fresh()->status)->toBe(DeviceStatusEnum::Pending);
});

it('keeps removed serials cancelled and carries legacy device links forward', function (): void {
    $receipts = Receipt::factory()->count(2)->create($this->receiptAttributes);
    $removed = Device::factory()->create(['model_id' => $this->good->id]);
    $legacy = Device::factory()->create(['model_id' => $this->good->id, 'status' => DeviceStatusEnum::InStock]);
    $statuses = app(DeviceStatusService::class);
    $statuses->receive($removed, $receipts->last(), 'receive');
    $statuses->cancelSource($receipts->last(), [$removed->id], 'removed');
    $receipts->last()->devices()->attach([$removed->id, $legacy->id]);

    $merged = MergeReceipts::run($receipts);

    expect($merged->devices()->count())->toBe(2)
        ->and($merged->activeDeviceIds())->toBe([$legacy->id])
        ->and($removed->fresh()->status)->toBe(DeviceStatusEnum::Pending)
        ->and($legacy->fresh()->status)->toBe(DeviceStatusEnum::InStock)
        ->and($merged->statusOperations()->whereNotNull('cancelled_at')->count())->toBe(1);
});

it('rejects overlapping serials without moving history or quantities', function (): void {
    $receipts = Receipt::factory()->count(2)->create($this->receiptAttributes);
    $device = Device::factory()->create(['model_id' => $this->good->id]);

    foreach ($receipts as $receipt) {
        app(DeviceStatusService::class)->receive($device, $receipt, 'receive');
        $receipt->devices()->attach($device);
    }

    expect(fn () => MergeReceipts::run($receipts))->toThrow(ValidationException::class)
        ->and(Receipt::query()->count())->toBe(2)
        ->and($receipts->first()->statusOperations()->count())->toBe(1)
        ->and($receipts->last()->statusOperations()->count())->toBe(1)
        ->and((float) WarehouseBalance::query()->sole()->amount)->toBe(6.0);
});

it('rolls back the merge if saving the target fails', function (): void {
    $receipts = Receipt::factory()->count(2)->create($this->receiptAttributes);
    $device = Device::factory()->create(['model_id' => $this->good->id]);
    app(DeviceStatusService::class)->receive($device, $receipts->last(), 'receive');
    $receipts->last()->devices()->attach($device);
    CalculateWarehouseBalanceFromDate::mock()->shouldReceive('handle')->once()->andThrow(new RuntimeException('Balance failed'));

    expect(fn () => MergeReceipts::run($receipts))->toThrow(RuntimeException::class, 'Balance failed')
        ->and(Receipt::query()->count())->toBe(2)
        ->and($receipts->first()->fresh()->amount)->toBe(3)
        ->and($receipts->last()->devices()->count())->toBe(1)
        ->and($device->fresh()->currentStatusOperation->source_id)->toBe($receipts->last()->id);
});
