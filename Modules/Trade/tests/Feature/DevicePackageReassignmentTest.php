<?php

use App\Models\User;
use Filament\Actions\EditAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Modules\Cash\Models\Currency;
use Modules\Inventory\Models\Warehouse;
use Modules\Inventory\Models\WarehouseBalance;
use Modules\Trade\Database\Factories\GoodFactory;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Enums\OrderStatusesEnum;
use Modules\Trade\Filament\Resources\DevicePackageResource\Pages\EditDevicePackage;
use Modules\Trade\Filament\Resources\DevicePackageResource\RelationManagers\DevicesRelationManager;
use Modules\Trade\Filament\Resources\DeviceResource\Pages\ListDevices;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\DevicePackage;
use Modules\Trade\Models\Order;
use Modules\Trade\Models\OrderItem;
use Modules\Trade\Services\DeviceManagementService;
use Modules\Trade\Services\DeviceStatusService;
use Spatie\Permission\Models\Permission;

beforeEach(function (): void {
    $currency = new Currency(['name' => 'UZS', 'code' => 'UZS']);
    $currency->id = Currency::UZS_ID;
    $currency->save();

    $this->good = GoodFactory::new()->create();
    $this->originalPackage = DevicePackage::create(['barcode' => 'C-ORIGINAL', 'model_id' => $this->good->id]);
    $this->targetPackage = DevicePackage::create(['barcode' => 'C-TARGET', 'model_id' => $this->good->id]);
    $this->user = User::factory()->create();

    foreach (['ViewAny:Device', 'Update:Device'] as $permission) {
        $this->user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
    }

    $this->actingAs($this->user);
    Filament::setCurrentPanel('trade');
});

it('changes the box from the device edit modal and records the move', function (): void {
    $device = Device::factory()->create([
        'model_id' => $this->good->id,
        'device_package_id' => $this->originalPackage->id,
        'status' => DeviceStatusEnum::InStock,
    ]);

    Livewire::test(ListDevices::class)
        ->mountAction(TestAction::make(EditAction::class)->table($device))
        ->assertActionDataSet(['device_package_id' => $this->originalPackage->id])
        ->fillForm(['device_package_id' => $this->targetPackage->id])
        ->callMountedAction()
        ->assertHasNoActionErrors();

    $device->refresh();
    $operation = $device->currentStatusOperation;
    expect($device->device_package_id)->toBe($this->targetPackage->id)
        ->and($device->status)->toBe(DeviceStatusEnum::InStock)
        ->and($operation->operation_type)->toBe('placement')
        ->and($operation->before_state['device_package_id'])->toBe($this->originalPackage->id)
        ->and($operation->after_state['device_package_id'])->toBe($this->targetPackage->id)
        ->and($operation->actor_id)->toBe($this->user->id);
});

it('offers boxes only for the device product', function (): void {
    $otherPackage = DevicePackage::create(['barcode' => 'C-OTHER-GOOD', 'model_id' => GoodFactory::new()->create()->id]);
    $device = Device::factory()->create(['model_id' => $this->good->id]);

    Livewire::test(ListDevices::class)
        ->mountAction(TestAction::make(EditAction::class)->table($device))
        ->assertFormFieldExists('device_package_id', checkFieldUsing: function (Select $field) use ($otherPackage): bool {
            $options = $field->getOptions();

            return isset($options[$this->originalPackage->id], $options[$this->targetPackage->id])
                && ! isset($options[$otherPackage->id])
                && $field->isSearchable();
        });
});

it('preserves status and the active order when moving a device', function (DeviceStatusEnum $status): void {
    $device = Device::factory()->create([
        'model_id' => $this->good->id,
        'device_package_id' => $this->originalPackage->id,
        'status' => $status,
    ]);
    $orderId = null;

    if (in_array($status, [DeviceStatusEnum::Reserved, DeviceStatusEnum::Sold], true)) {
        $order = Order::withoutEvents(fn (): Order => Order::create([
            'date' => now()->toDateString(),
            'warehouse_id' => Warehouse::factory()->create()->id,
            'status' => $status === DeviceStatusEnum::Sold ? OrderStatusesEnum::COMPLETED : OrderStatusesEnum::PROCESSING,
        ]));
        $orderId = $order->id;
        $device->forceFill(['active_order_id' => $orderId])->saveQuietly();
    }

    app(DeviceManagementService::class)->update($device, ['device_package_id' => $this->targetPackage->id]);

    expect($device->fresh()->device_package_id)->toBe($this->targetPackage->id)
        ->and($device->fresh()->status)->toBe($status)
        ->and($device->fresh()->active_order_id)->toBe($orderId);
})->with(DeviceStatusEnum::cases());

it('rejects a missing or incompatible destination box without changing the device or its history', function (string $destination): void {
    $device = Device::factory()->create(['model_id' => $this->good->id, 'device_package_id' => $this->originalPackage->id]);
    $packageId = $destination === 'missing' ? 999999 : DevicePackage::create([
        'barcode' => 'C-INCOMPATIBLE', 'model_id' => GoodFactory::new()->create()->id,
    ])->id;

    expect(fn () => app(DeviceManagementService::class)->update($device, ['device_package_id' => $packageId]))
        ->toThrow(ValidationException::class);

    expect($device->fresh()->device_package_id)->toBe($this->originalPackage->id)
        ->and($device->fresh()->statusOperations()->count())->toBe(0);
})->with(['missing', 'different product']);

it('does not add history when the selected box has not changed', function (): void {
    $device = Device::factory()->create(['model_id' => $this->good->id, 'device_package_id' => $this->originalPackage->id]);

    app(DeviceManagementService::class)->update($device, ['device_package_id' => (string) $this->originalPackage->id]);

    expect($device->fresh()->statusOperations()->count())->toBe(0);
});

it('can attach an unpackaged device and clear its box through the edit modal', function (): void {
    $device = Device::factory()->create(['model_id' => $this->good->id]);

    Livewire::test(ListDevices::class)
        ->callAction(TestAction::make(EditAction::class)->table($device), data: ['device_package_id' => $this->targetPackage->id])
        ->assertHasNoActionErrors();
    expect($device->fresh()->device_package_id)->toBe($this->targetPackage->id);

    Livewire::test(ListDevices::class)
        ->callAction(TestAction::make(EditAction::class)->table($device), data: ['device_package_id' => null])
        ->assertHasNoActionErrors();
    expect($device->fresh()->device_package_id)->toBeNull()
        ->and($device->fresh()->status)->toBe(DeviceStatusEnum::Pending)
        ->and($device->fresh()->statusOperations()->where('operation_type', 'placement')->count())->toBe(2);
});

it('requires permission to edit the device before moving it', function (): void {
    $device = Device::factory()->create(['model_id' => $this->good->id, 'device_package_id' => $this->originalPackage->id]);
    $this->actingAs(User::factory()->create());

    expect(fn () => app(DeviceManagementService::class)->update($device, ['device_package_id' => $this->targetPackage->id]))
        ->toThrow(AuthorizationException::class);

    expect($device->fresh()->device_package_id)->toBe($this->originalPackage->id);
});

it('keeps the existing protection against implicit transfers during scans and imports', function (): void {
    $device = Device::factory()->create(['model_id' => $this->good->id, 'device_package_id' => $this->originalPackage->id]);

    expect(fn () => app(DeviceStatusService::class)->recordPlacement($device, $device, 'scan-placement', $this->targetPackage->id))
        ->toThrow(ValidationException::class);

    expect($device->fresh()->device_package_id)->toBe($this->originalPackage->id);
});

it('rejects a forged box selection from another product in the edit modal', function (): void {
    $device = Device::factory()->create(['model_id' => $this->good->id, 'device_package_id' => $this->originalPackage->id]);
    $otherPackage = DevicePackage::create(['barcode' => 'C-OTHER-PRODUCT', 'model_id' => GoodFactory::new()->create()->id]);

    Livewire::test(ListDevices::class)
        ->callAction(TestAction::make(EditAction::class)->table($device), data: ['device_package_id' => $otherPackage->id])
        ->assertHasActionErrors(['device_package_id']);

    expect($device->fresh()->device_package_id)->toBe($this->originalPackage->id)
        ->and($device->fresh()->statusOperations()->count())->toBe(0);
});

it('rolls back the box change if another submitted change fails', function (): void {
    $device = Device::factory()->create([
        'model_id' => $this->good->id,
        'device_package_id' => $this->originalPackage->id,
        'status' => DeviceStatusEnum::InStock,
    ]);

    expect(fn () => app(DeviceManagementService::class)->update($device, [
        'device_package_id' => $this->targetPackage->id,
        'status' => DeviceStatusEnum::Reserved->value,
    ]))->toThrow(ValidationException::class);

    expect($device->fresh()->device_package_id)->toBe($this->originalPackage->id)
        ->and($device->fresh()->status)->toBe(DeviceStatusEnum::InStock)
        ->and($device->fresh()->statusOperations()->count())->toBe(0);
});

it('can rewind a recorded move to restore the previous box and status', function (): void {
    $device = Device::factory()->create([
        'model_id' => $this->good->id,
        'device_package_id' => $this->originalPackage->id,
        'status' => DeviceStatusEnum::InStock,
    ]);
    app(DeviceManagementService::class)->update($device, ['device_package_id' => $this->targetPackage->id]);
    $operation = $device->fresh()->currentStatusOperation;

    app(DeviceStatusService::class)->cancelSource($device, operationIds: [$operation->id]);

    expect($device->fresh()->device_package_id)->toBe($this->originalPackage->id)
        ->and($device->fresh()->status)->toBe(DeviceStatusEnum::InStock)
        ->and($operation->fresh()->cancelled_at)->not->toBeNull();
});

it('marks an in-stock device sold from the edit form with actor history and no accounting changes', function (bool $insidePackage): void {
    foreach (['ViewAny:DevicePackage', 'View:DevicePackage', 'Update:DevicePackage'] as $permission) {
        $this->user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
    }
    $device = Device::factory()->create([
        'model_id' => $this->good->id, 'device_package_id' => $this->originalPackage->id,
        'status' => DeviceStatusEnum::InStock,
    ]);
    $other = Device::factory()->create(['model_id' => $this->good->id, 'status' => DeviceStatusEnum::InStock]);
    $otherBefore = $other->fresh()->getAttributes();
    $balance = WarehouseBalance::query()->create([
        'warehouse_id' => Warehouse::factory()->create()->id, 'item_id' => $this->good->id,
        'date' => now()->toDateString(), 'amount' => 2,
    ]);
    $balanceBefore = $balance->fresh()->getAttributes();
    $component = $insidePackage
        ? Livewire::test(DevicesRelationManager::class, [
            'ownerRecord' => $this->originalPackage,
            'pageClass' => EditDevicePackage::class,
        ])
        : Livewire::test(ListDevices::class);

    $component->mountAction(TestAction::make(EditAction::class)->table($device))
        ->fillForm(['status' => DeviceStatusEnum::Sold->value])
        ->callMountedAction()->assertHasNoActionErrors();

    $device->refresh();
    $operation = $device->currentStatusOperation;
    expect($device->status)->toBe(DeviceStatusEnum::Sold)
        ->and($device->active_order_id)->toBeNull()
        ->and($device->device_package_id)->toBe($this->originalPackage->id)
        ->and($operation->operation_type)->toBe('adjustment')
        ->and($operation->operation_key)->toStartWith('manual-sale:')
        ->and($operation->before_state['status'])->toBe(DeviceStatusEnum::InStock->value)
        ->and($operation->after_state['status'])->toBe(DeviceStatusEnum::Sold->value)
        ->and($operation->actor_id)->toBe($this->user->id)
        ->and($other->fresh()->getAttributes())->toBe($otherBefore)
        ->and($balance->fresh()->getAttributes())->toBe($balanceBefore);
    $this->assertDatabaseCount('orders', 0);
    $this->assertDatabaseCount('order_items', 0);
    $this->assertDatabaseCount('order_payments', 0);
    $this->assertDatabaseCount('debt_ledgers', 0);

    app(DeviceStatusService::class)->rebuild($device);
    expect($device->fresh()->status)->toBe(DeviceStatusEnum::Sold);
    $count = $device->statusOperations()->count();
    $component->mountAction(TestAction::make(EditAction::class)->table($device))
        ->fillForm(['status' => DeviceStatusEnum::Sold->value])
        ->callMountedAction()->assertHasNoActionErrors();
    expect($device->statusOperations()->count())->toBe($count);
})->with(['device list' => false, 'package contents' => true]);

it('rejects manual sale of devices that are not in stock', function (DeviceStatusEnum $status): void {
    $device = Device::factory()->create(['model_id' => $this->good->id, 'status' => $status]);
    expect(fn () => app(DeviceManagementService::class)->update($device, ['status' => DeviceStatusEnum::Sold->value]))
        ->toThrow(ValidationException::class);
    expect($device->fresh()->status)->toBe($status);
    $this->assertDatabaseCount('device_status_operations', 0);
})->with([DeviceStatusEnum::Pending, DeviceStatusEnum::Reserved, DeviceStatusEnum::Defective, DeviceStatusEnum::Returned]);

it('rejects manual sale when an order is already linked and rolls back package edits', function (): void {
    $device = Device::factory()->create([
        'model_id' => $this->good->id, 'device_package_id' => $this->originalPackage->id,
        'status' => DeviceStatusEnum::InStock,
    ]);
    $order = Order::withoutEvents(fn (): Order => Order::create([
        'date' => now()->toDateString(), 'warehouse_id' => Warehouse::factory()->create()->id,
        'status' => OrderStatusesEnum::COMPLETED,
    ]));
    $item = OrderItem::withoutEvents(fn (): OrderItem => OrderItem::create([
        'order_id' => $order->id, 'warehouse_id' => $order->warehouse_id,
        'item_id' => $this->good->id, 'amount' => 1, 'price' => 1000,
    ]));
    $item->devices()->attach($device);
    expect(fn () => app(DeviceManagementService::class)->update($device, [
        'status' => DeviceStatusEnum::Sold->value, 'device_package_id' => $this->targetPackage->id,
    ]))->toThrow(ValidationException::class);
    expect($device->fresh()->status)->toBe(DeviceStatusEnum::InStock)
        ->and($device->fresh()->device_package_id)->toBe($this->originalPackage->id);
    $this->assertDatabaseCount('device_status_operations', 0);
});

it('requires device update permission to manually mark sold', function (): void {
    $device = Device::factory()->create(['model_id' => $this->good->id, 'status' => DeviceStatusEnum::InStock]);
    $this->actingAs(User::factory()->create());
    expect(fn () => app(DeviceManagementService::class)->update($device, ['status' => DeviceStatusEnum::Sold->value]))
        ->toThrow(AuthorizationException::class);
    expect($device->fresh()->status)->toBe(DeviceStatusEnum::InStock);
    $this->assertDatabaseCount('device_status_operations', 0);
});
