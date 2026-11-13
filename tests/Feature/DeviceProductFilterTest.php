<?php

use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Modules\Cash\Models\Currency;
use Modules\Trade\Database\Factories\GoodFactory;
use Modules\Trade\Filament\Resources\DeviceResource\Pages\ListDevices;
use Modules\Trade\Models\Device;
use Spatie\Permission\Models\Permission;

beforeEach(function () {
    $currency = new Currency(['name' => 'UZS', 'code' => 'UZS']);
    $currency->id = Currency::UZS_ID;
    $currency->save();

    Filament::setCurrentPanel('trade');
    $user = User::factory()->create();
    $user->givePermissionTo(Permission::findOrCreate('ViewAny:Device', 'web'));
    $this->actingAs($user);
});

it('shows every product when opening the device product filter', function () {
    $goods = GoodFactory::new()->count(55)->sequence(
        fn ($sequence): array => ['name' => sprintf('Product %02d', $sequence->index)],
    )->create();
    $device = Device::factory()->create(['model_id' => $goods->last()->id]);
    $otherDevice = Device::factory()->create(['model_id' => $goods->first()->id]);

    $component = Livewire::test(ListDevices::class)
        ->assertCanSeeTableRecords([$device, $otherDevice]);
    $select = $component->instance()->getTableFiltersForm()->getComponentByStatePath('model_id.value');

    expect(array_keys($select->getOptions()))->toEqualCanonicalizing($goods->modelKeys())
        ->and($select->getOptionsLimit())->toBeGreaterThanOrEqual($goods->count())
        ->and($select->hasDynamicOptions())->toBeFalse()
        ->and($select->hasDynamicSearchResults())->toBeFalse();

    $options = $select->getOptionsForJs();

    expect(array_column($options, 'value'))->toBe(array_map('strval', $goods->modelKeys()))
        ->and(array_column($options, 'label'))->toBe($goods->pluck('name')->all());

    $component->filterTable('model_id', $goods->last()->id)
        ->assertCanSeeTableRecords([$device])
        ->assertCanNotSeeTableRecords([$otherDevice])
        ->resetTableFilters()
        ->assertCanSeeTableRecords([$device, $otherDevice]);
});

it('opens the device product filter with an empty catalog', function () {
    $component = Livewire::test(ListDevices::class)->assertSuccessful();
    $select = $component->instance()->getTableFiltersForm()->getComponentByStatePath('model_id.value');

    expect($select->getOptions())->toBe([])
        ->and($select->getOptionsLimit())->toBeGreaterThan(0);
});
