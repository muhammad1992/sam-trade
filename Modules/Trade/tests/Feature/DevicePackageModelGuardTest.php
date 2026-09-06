<?php

use App\Models\User;
use Filament\Actions\EditAction;
use Filament\Actions\Testing\TestAction;
use Filament\Actions\ViewAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Text;
use Livewire\Livewire;
use Modules\Cash\Models\Currency;
use Modules\Inventory\Models\Warehouse;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Enums\ModuleTypeEnum;
use Modules\Trade\Filament\Resources\DeviceResource\Pages\ListDevices;
use Modules\Trade\Filament\Resources\ModuleReplacementResource\ModuleReplacementResource;
use Modules\Trade\Livewire\DevicePackageApp;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\DevicePackage;
use Modules\Trade\Models\Good;
use Modules\Trade\Models\ModuleReplacement;
use Spatie\Permission\Models\Permission;

beforeEach(function () {
    $currency = new Currency(['name' => 'UZS', 'code' => 'UZS']);
    $currency->id = Currency::UZS_ID;
    $currency->save();

    Filament::setCurrentPanel('trade');
});

it('rejects an existing device that belongs to another good', function () {
    $packageGood = Good::create(['name' => 'Товар коробки', 'status' => true]);
    $deviceGood = Good::create(['name' => 'Товар устройства', 'status' => true]);
    $device = Device::create([
        'barcode' => '023259110501',
        'factory_number' => '023259110501',
        'model_id' => $deviceGood->id,
        'status' => DeviceStatusEnum::InStock,
    ]);

    Livewire::test(DevicePackageApp::class)
        ->call('save', [
            'model_id' => $packageGood->id,
            'barcode' => 'C13A0161000501',
            'devices' => [[
                'barcode' => $device->barcode,
                'factory_number' => $device->factory_number,
            ]],
        ])
        ->assertReturned([
            'success' => false,
            'message' => "Устройство $device->barcode относится к другому товару",
        ]);

    expect($device->fresh()->model_id)->toBe($deviceGood->id)
        ->and($device->device_package_id)->toBeNull()
        ->and(DevicePackage::query()->where('barcode', 'C13A0161000501')->exists())->toBeFalse();
});

it('allows changing the good only while a device is pending', function () {
    $good = Good::create(['name' => 'Счётчик', 'status' => true]);
    $pendingDevice = Device::create([
        'barcode' => '023259110502',
        'factory_number' => '023259110502',
        'model_id' => $good->id,
        'status' => DeviceStatusEnum::Pending,
    ]);
    $stockDevice = Device::create([
        'barcode' => '023259110503',
        'factory_number' => '023259110503',
        'model_id' => $good->id,
        'status' => DeviceStatusEnum::InStock,
    ]);
    $user = User::factory()->create();

    foreach (['ViewAny:Device', 'Update:Device'] as $permission) {
        $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
    }

    $this->actingAs($user);

    Livewire::test(ListDevices::class)
        ->mountAction(TestAction::make(EditAction::class)->table($pendingDevice))
        ->assertFormFieldEnabled('model_id')
        ->assertFormFieldExists(
            'model_id',
            checkFieldUsing: function (Select $field): bool {
                $helperText = $field->getChildSchema(Field::BELOW_CONTENT_SCHEMA_KEY)?->getComponents()[0] ?? null;

                return $helperText instanceof Text
                    && $helperText->getContent() === 'Товар меняется документом «Замена модуля»';
            },
        );

    Livewire::test(ListDevices::class)
        ->mountAction(TestAction::make(EditAction::class)->table($stockDevice))
        ->assertFormFieldDisabled('model_id');
});

it('shows active module replacement history on the device card', function () {
    $warehouse = Warehouse::factory()->create();
    $fromGood = Good::create(['name' => 'Стандартный счётчик', 'status' => true]);
    $toGood = Good::create(['name' => 'Модифицированный счётчик', 'status' => true]);
    $device = Device::create([
        'barcode' => '023259110504',
        'factory_number' => '023259110504',
        'model_id' => $toGood->id,
        'status' => DeviceStatusEnum::InStock,
    ]);
    $replacement = ModuleReplacement::create([
        'date' => '2026-09-06',
        'warehouse_id' => $warehouse->id,
        'new_module' => ModuleTypeEnum::PLC,
    ]);
    $replacement->devices()->create([
        'device_id' => $device->id,
        'from_model_id' => $fromGood->id,
        'to_model_id' => $toGood->id,
    ]);
    $user = User::factory()->create();

    foreach (['ViewAny:Device', 'View:Device'] as $permission) {
        $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
    }

    $this->actingAs($user);

    Livewire::test(ListDevices::class)
        ->mountAction(TestAction::make(ViewAction::class)->table($device))
        ->assertMountedActionModalSee('Замена модуля')
        ->assertMountedActionModalSee('06.09.2026')
        ->assertMountedActionModalSee('Стандартный счётчик → Модифицированный счётчик')
        ->assertMountedActionModalSee('Открыть замену')
        ->assertMountedActionModalSeeHtml(
            ModuleReplacementResource::getUrl('view', ['record' => $replacement]),
        );
});
