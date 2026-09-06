<?php

use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Livewire\Livewire;
use Modules\Cash\Models\Currency;
use Modules\Inventory\Models\Warehouse;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Enums\ModuleTypeEnum;
use Modules\Trade\Filament\Resources\ModuleReplacementResource\ModuleReplacementResource;
use Modules\Trade\Filament\Resources\ModuleReplacementResource\Pages\ListModuleReplacements;
use Modules\Trade\Filament\Resources\ModuleReplacementResource\Pages\ViewModuleReplacement;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\DevicePackage;
use Modules\Trade\Models\Good;
use Modules\Trade\Models\ModuleReplacement;
use Modules\Trade\Services\DeviceStatusService;
use Spatie\Permission\Models\Permission;

beforeEach(function () {
    $currency = new Currency(['name' => 'UZS', 'code' => 'UZS']);
    $currency->id = Currency::UZS_ID;
    $currency->save();

    Filament::setCurrentPanel('trade');
});

/**
 * @param  list<string>  $permissions
 */
function replacementResourceUser(array $permissions): User
{
    $user = User::factory()->create();

    foreach ($permissions as $permission) {
        $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
    }

    return $user;
}

/**
 * @return array{replacement: ModuleReplacement, device: Device, package: DevicePackage, fromGood: Good, toGood: Good}
 */
function replacementResourceDocument(): array
{
    $warehouse = Warehouse::factory()->create(['name' => 'Главный склад']);
    $fromGood = Good::create(['name' => 'Стандартный счётчик', 'status' => true]);
    $toGood = Good::create(['name' => 'Модифицированный счётчик', 'status' => true]);
    $package = DevicePackage::create([
        'barcode' => 'C13A0161000601',
        'model_id' => $toGood->id,
    ]);
    $device = Device::create([
        'barcode' => '023259110601',
        'factory_number' => '023259110601',
        'model_id' => $fromGood->id,
        'device_package_id' => $package->id,
        'status' => DeviceStatusEnum::InStock,
    ]);
    $replacement = ModuleReplacement::create([
        'date' => '2026-09-06',
        'warehouse_id' => $warehouse->id,
        'new_module' => ModuleTypeEnum::PLC,
        'note' => 'Проверка ресурса',
    ]);

    $replacement->devices()->create([
        'device_id' => $device->id,
        'from_model_id' => $fromGood->id,
        'to_model_id' => $toGood->id,
        'device_package_id' => $package->id,
    ]);

    app(DeviceStatusService::class)->recordPlacement($device, $replacement, 'fixture', $package->id, $toGood->id);

    return compact('replacement', 'device', 'package', 'fromGood', 'toGood');
}

it('lists module replacements without create or edit actions', function () {
    ['replacement' => $replacement] = replacementResourceDocument();
    $this->actingAs(replacementResourceUser(['ViewAny:ModuleReplacement']));

    expect(ModuleReplacementResource::getModelLabel())->toBe('Замена модуля')
        ->and(ModuleReplacementResource::getPluralModelLabel())->toBe('Замены модулей')
        ->and(ModuleReplacementResource::getNavigationGroup())->toBe('Торговля')
        ->and(ModuleReplacementResource::getNavigationSort())->toBe(5)
        ->and(ModuleReplacementResource::getNavigationIcon())->toBe('heroicon-o-arrows-right-left')
        ->and(ModuleReplacementResource::getPages())->toHaveKeys(['index', 'view'])
        ->and(ModuleReplacementResource::getPages())->not->toHaveKeys(['create', 'edit']);

    Livewire::test(ListModuleReplacements::class)
        ->assertCanSeeTableRecords([$replacement])
        ->assertTableColumnExists('date')
        ->assertTableColumnExists('warehouse.name')
        ->assertTableColumnExists('new_module')
        ->assertTableColumnStateSet('devices_count', 1, record: $replacement)
        ->assertTableColumnStateSet('packages_count', 1, record: $replacement)
        ->assertTableColumnStateSet(
            'model_changes',
            'Стандартный счётчик → Модифицированный счётчик',
            record: $replacement,
        )
        ->assertActionDoesNotExist(TestAction::make('create')->table())
        ->assertActionDoesNotExist(TestAction::make('edit')->table($replacement));
});

it('shows document details and groups devices by package', function () {
    ['replacement' => $replacement] = replacementResourceDocument();
    $this->actingAs(replacementResourceUser([
        'ViewAny:ModuleReplacement',
        'View:ModuleReplacement',
    ]));

    Livewire::test(ViewModuleReplacement::class, ['record' => $replacement->getRouteKey()])
        ->assertOk()
        ->assertSee('06.09.2026')
        ->assertSee('Главный склад')
        ->assertSee('PLC')
        ->assertSee('Проверка ресурса')
        ->assertSee('C13A0161000601')
        ->assertSee('023259110601')
        ->assertSee('Стандартный счётчик')
        ->assertSee('Модифицированный счётчик')
        ->assertActionDoesNotExist('edit');
});

it('keeps the document and shows a danger notification when revert is blocked', function () {
    ['replacement' => $replacement, 'device' => $device, 'toGood' => $toGood] = replacementResourceDocument();
    $device->update(['status' => DeviceStatusEnum::Sold]);
    $this->actingAs(replacementResourceUser([
        'ViewAny:ModuleReplacement',
        'View:ModuleReplacement',
        'Delete:ModuleReplacement',
    ]));

    Livewire::test(ViewModuleReplacement::class, ['record' => $replacement->getRouteKey()])
        ->callAction(DeleteAction::class)
        ->assertActionHalted()
        ->assertNotified(
            Notification::make()
                ->title('Замена модуля не может быть удалена: устройства изменились')
                ->danger(),
        );

    expect($replacement->fresh()->trashed())->toBeFalse()
        ->and($device->fresh()->model_id)->toBe($toGood->id);
});

it('deletes a replaceable document and restores device and package goods', function () {
    [
        'replacement' => $replacement,
        'device' => $device,
        'package' => $package,
        'fromGood' => $fromGood,
    ] = replacementResourceDocument();
    $this->actingAs(replacementResourceUser([
        'ViewAny:ModuleReplacement',
        'View:ModuleReplacement',
        'Delete:ModuleReplacement',
    ]));

    Livewire::test(ViewModuleReplacement::class, ['record' => $replacement->getRouteKey()])
        ->callAction(DeleteAction::class);

    expect($replacement->fresh()->trashed())->toBeTrue()
        ->and($device->fresh()->model_id)->toBe($fromGood->id)
        ->and($package->fresh()->model_id)->toBe($fromGood->id);
});
