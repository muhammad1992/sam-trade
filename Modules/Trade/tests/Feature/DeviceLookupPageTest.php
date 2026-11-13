<?php

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Js;
use Livewire\Livewire;
use Modules\Inventory\Models\Receipt;
use Modules\Inventory\Models\Warehouse;
use Modules\Trade\Database\Factories\GoodFactory;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Enums\OrderStatusesEnum;
use Modules\Trade\Filament\Pages\DeviceLookup;
use Modules\Trade\Filament\Resources\OrderResource\OrderResource;
use Modules\Trade\Models\Customer;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\DevicePackage;
use Modules\Trade\Models\Order;
use Modules\Trade\Services\DeviceStatusService;
use Spatie\Permission\Models\Permission;

require_once __DIR__.'/../../../Mobile/tests/Feature/Helpers.php';

beforeEach(function (): void {
    mobileCurrency();
    Filament::setCurrentPanel('trade');
    $this->user = User::factory()->create(['name' => 'Складчи']);
    $this->actingAs($this->user);
    $this->withoutVite();
});

function lookupPageSale(Device $device): Order
{
    $order = Order::withoutEvents(fn (): Order => Order::create([
        'date' => '2026-09-18', 'warehouse_id' => Warehouse::factory()->create()->id,
        'customer_id' => Customer::create(['name' => 'Мижоз lookup'])->id,
        'status' => OrderStatusesEnum::COMPLETED,
    ]));
    app(DeviceStatusService::class)->reserve($device, $order, 'reserve');
    app(DeviceStatusService::class)->sell($device, $order, 'sale');

    return $order;
}

it('opens the page and navigation without any shield permissions', function (): void {
    $device = Device::factory()->create();
    $this->get(DeviceLookup::getUrl(panel: 'trade'))->assertSuccessful()->assertSee('Поиск устройства');
    expect(DeviceLookup::canAccess())->toBeTrue()
        ->and(DeviceLookup::shouldRegisterNavigation())->toBeTrue()
        ->and($this->user->getAllPermissions())->toHaveCount(0)
        ->and(config('filament-shield.pages.exclude'))->toContain(DeviceLookup::class);
    Livewire::test(DeviceLookup::class)->set('query', $device->barcode)->call('search')->assertSee($device->barcode);
});

it('immediately displays an initial query from the url and retains it after searches', function (): void {
    $device = Device::factory()->create();
    $this->get(DeviceLookup::getUrl(['q' => $device->barcode], panel: 'trade'))->assertSuccessful()->assertSee($device->barcode);
    Livewire::withQueryParams(['q' => $device->barcode])->test(DeviceLookup::class)
        ->assertSet('query', $device->barcode)->assertSee('История устройства')
        ->set('query', '  unknown-query  ')->call('search')->assertSet('searched', 'unknown-query')->assertSee('Ничего не найдено');
});

it('shows receipt and current sale dates customers and actors while hiding unauthorized links', function (): void {
    $device = Device::factory()->create();
    $receipt = Receipt::withoutEvents(fn (): Receipt => Receipt::factory()->create([
        'date' => '2026-09-17', 'warehouse_id' => Warehouse::factory()->create()->id, 'item_id' => $device->model_id,
    ]));
    $receipt->devices()->attach($device);
    app(DeviceStatusService::class)->receive($device, $receipt, 'receipt');
    $seller = User::factory()->create(['name' => 'Продавец lookup']);
    $this->actingAs($seller);
    $order = lookupPageSale($device);
    $this->actingAs($this->user);
    Livewire::test(DeviceLookup::class)->call('open', $device->barcode)
        ->assertSee('17.09.2026')->assertSee('18.09.2026')->assertSee('Мижоз lookup')
        ->assertSee($this->user->name)->assertSee($seller->name)
        ->assertDontSee('Открыть заказ')->assertDontSee('Открыть приход')
        ->assertDontSee(OrderResource::getUrl('view', ['record' => $order], panel: 'trade'), false);
});

it('shows order links only with both list and record view permissions', function (): void {
    $device = Device::factory()->create(['status' => DeviceStatusEnum::InStock]);
    $order = lookupPageSale($device);
    $view = Permission::findOrCreate('View:Order', 'web');
    $list = Permission::findOrCreate('ViewAny:Order', 'web');
    $this->user->givePermissionTo($view);
    Livewire::test(DeviceLookup::class)->call('open', $device->barcode)->assertDontSee('Открыть заказ');
    $this->user->givePermissionTo($list);
    Livewire::test(DeviceLookup::class)->call('open', $device->barcode)->assertSee('Открыть заказ')
        ->assertSee(OrderResource::getUrl('view', ['record' => $order], panel: 'trade'), false);
});

it('keeps deleted document history visible without its link even for authorized users', function (): void {
    $device = Device::factory()->create(['status' => DeviceStatusEnum::InStock]);
    $order = lookupPageSale($device);
    foreach (['View:Order', 'ViewAny:Order'] as $name) {
        $this->user->givePermissionTo(Permission::findOrCreate($name, 'web'));
    }
    $order->forceFill(['deleted_at' => now()])->saveQuietly();
    Livewire::test(DeviceLookup::class)->call('open', $device->barcode)
        ->assertSee('Мижоз lookup')->assertSee('документ удалён')->assertDontSee('Открыть заказ');
});

it('shows package counts devices and current sales and opens a selected device', function (): void {
    $good = GoodFactory::new()->create(['name' => 'Товар lookup', 'units_per_package' => 6]);
    $package = DevicePackage::create(['barcode' => 'C-LOOKUP', 'model_id' => $good->id, 'container_number' => 'CONTAINER-7', 'note' => 'Примечание lookup']);
    $first = Device::factory()->create(['device_package_id' => $package->id, 'model_id' => $good->id, 'status' => DeviceStatusEnum::InStock]);
    $sold = Device::factory()->create(['device_package_id' => $package->id, 'model_id' => $good->id, 'status' => DeviceStatusEnum::InStock]);
    lookupPageSale($sold);
    $outside = Device::factory()->create();
    Livewire::test(DeviceLookup::class)->call('open', $package->barcode)
        ->assertSee('На складе 1')->assertSee('Продано 1')->assertSeeText('2 / 6')
        ->assertSee($first->barcode)->assertSee($sold->barcode)->assertDontSee($outside->barcode)
        ->assertSee('CONTAINER-7')->assertSee('Примечание lookup')->assertSee('Мижоз lookup')
        ->call('open', $sold->barcode, 'device')->assertSee('История устройства')->assertDontSee('Открыть заказ');
});

it('shows partial candidates and can select repeated legacy serial numbers by their unique barcode', function (): void {
    $first = Device::factory()->create(['factory_number' => 'DUPLICATE123']);
    Device::factory()->create(['factory_number' => 'DUPLICATE123']);
    $component = Livewire::test(DeviceLookup::class)->set('query', 'ICATE')->call('search')->assertSee('Устройства');
    expect($component->instance()->result['type'])->toBe('candidates');
    $component->call('open', $first->barcode, 'device')->assertSee('История устройства');
});

it('selects and restores either kind when a device barcode collides with a package barcode', function (string $kind): void {
    $device = Device::factory()->create(['barcode' => 'SHARED123']);
    DevicePackage::create(['barcode' => 'SHARED123', 'model_id' => $device->model_id]);
    $component = Livewire::test(DeviceLookup::class)->call('open', 'SHARED123', $kind);
    expect($component->instance()->result['type'])->toBe($kind);
    $restored = Livewire::withQueryParams(['q' => 'SHARED123', 'kind' => $kind])->test(DeviceLookup::class);
    expect($restored->instance()->result['type'])->toBe($kind);
})->with(['device', 'package']);

it('shows an unregistered barcode hint and validates oversized input', function (): void {
    $good = GoodFactory::new()->make(['name' => 'Заводской товар']);
    $good->id = 11;
    $good->save();
    Livewire::test(DeviceLookup::class)->set('query', '023260999999')->call('search')
        ->assertSee('Ничего не найдено')->assertSee('По штрихкоду это Заводской товар')
        ->set('query', str_repeat('x', 256))->call('search')->assertHasErrors(['query' => 'max']);
});

it('clears empty searches and does not modify devices operations or document links', function (): void {
    $device = Device::factory()->create();
    $before = $device->fresh()->getAttributes();
    Livewire::test(DeviceLookup::class)->call('open', $device->barcode)->assertSee('История отсутствует.')
        ->set('query', '  ')->call('search')->assertSet('searched', '')->assertDontSee('История устройства');
    expect($device->fresh()->getAttributes())->toBe($before);
    $this->assertDatabaseCount('device_status_operations', 0);
    $this->assertDatabaseCount('receipt_devices', 0);
    $this->assertDatabaseCount('order_item_devices', 0);
});

it('renders the existing camera and hardware scanner integration on the lookup input', function (): void {
    Livewire::test(DeviceLookup::class)
        ->assertSee('data-barcode-scan-target="true"', false)
        ->assertSee('wire:keydown.enter.prevent="search"', false)
        ->assertSee('window.SamBarcodeScanner.open', false)
        ->assertSee('window.SamScan.deliver(code)', false)
        ->assertSee('Сканировать камерой');
});

it('requires permission to edit a receipt before linking to its batch edit page', function (): void {
    $device = Device::factory()->create();
    $receipt = Receipt::withoutEvents(fn (): Receipt => Receipt::factory()->create([
        'date' => '2026-09-17', 'warehouse_id' => Warehouse::factory()->create()->id, 'item_id' => $device->model_id,
    ]));
    $receipt->devices()->attach($device);
    foreach (['View:Receipt', 'ViewAny:Receipt'] as $name) {
        $this->user->givePermissionTo(Permission::findOrCreate($name, 'web'));
    }
    Livewire::test(DeviceLookup::class)->call('open', $device->barcode)->assertDontSee('Открыть приход');
    $this->user->givePermissionTo(Permission::findOrCreate('Update:Receipt', 'web'));
    Livewire::test(DeviceLookup::class)->call('open', $device->barcode)->assertSee('Открыть приход');
});

it('compiles lookup button arguments as javascript including quoted legacy barcodes', function (): void {
    $good = GoodFactory::new()->create();
    $package = DevicePackage::create(['barcode' => "C-LOOKUP'123", 'model_id' => $good->id]);
    $device = Device::factory()->create(['barcode' => "DEVICE'123", 'device_package_id' => $package->id]);
    $expectedPackageAction = 'open('.Js::from($package->barcode).', '.Js::from('package').')';
    Livewire::test(DeviceLookup::class)->call('open', $device->barcode)
        ->assertDontSee('@js(', false)->assertSee(e($expectedPackageAction), false);
    Livewire::test(DeviceLookup::class)->call('open', $package->barcode)
        ->assertDontSee('@js(', false);
    Device::factory()->create(['barcode' => "OTHERDEVICE'123"]);
    Livewire::test(DeviceLookup::class)->set('query', "VICE'123")->call('search')->assertDontSee('@js(', false);
});

it('displays defective availability and its previous stock status in device history', function (): void {
    $device = Device::factory()->create(['status' => DeviceStatusEnum::InStock]);
    app(DeviceStatusService::class)->adjust($device, DeviceStatusEnum::Defective, $device, 'inventory-check');

    Livewire::test(DeviceLookup::class)->call('open', $device->barcode)
        ->assertSee('Брак')->assertDontSee('Неизвестно')->assertSee('На складе')->assertSee('Ручное изменение статуса');
});
