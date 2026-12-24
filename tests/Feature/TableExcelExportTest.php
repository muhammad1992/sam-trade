<?php

use App\Filament\Resources\ProvinceResource\Pages\ManageProvinces;
use App\Filament\Resources\RegionResource\Pages\ManageRegions;
use App\Models\Province;
use App\Models\Region;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Modules\Cash\Filament\Resources\CashboxesResource\Pages\ManageCashboxes;
use Modules\Cash\Filament\Resources\CurrencyExchangeResource\Pages\ManageCurrencyExchange;
use Modules\Cash\Filament\Resources\ExpenseCategoryResource\Pages\ManageExpenseCategories;
use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\Currency;
use Modules\Cash\Models\CurrencyExchange;
use Modules\Cash\Models\ExpenseCategory;
use Modules\Inventory\Filament\Resources\WarehouseResource\Pages\ListWarehouses;
use Modules\Inventory\Filament\Resources\WarehouseTransferResource\Pages\ListWarehouseTransfers;
use Modules\Inventory\Models\Warehouse;
use Modules\Inventory\Models\WarehouseTransfer;
use Modules\Trade\Database\Factories\GoodFactory;

beforeEach(function (): void {
    Filament::setCurrentPanel('trade');
    Gate::before(fn (): bool => true);
    $this->actingAs(User::factory()->create());
    $this->withoutVite();
    Currency::query()->forceCreate(['id' => Currency::UZS_ID, 'name' => 'UZS', 'code' => 'UZS']);
    Currency::query()->forceCreate(['id' => Currency::USD_ID, 'name' => 'USD', 'code' => 'USD']);
});

it('downloads the table as an Excel file', function (string $page, Closure $createRecord): void {
    $createRecord();

    Livewire::test($page)
        ->callAction('export')
        ->assertHasNoActionErrors()
        ->assertFileDownloaded();
})->with([
    'currency exchanges' => [ManageCurrencyExchange::class, fn () => CurrencyExchange::withoutEvents(fn () => CurrencyExchange::query()->create([
        'date' => '2026-12-25',
        'cashbox_id' => Cashbox::factory()->create()->id,
        'from_currency_id' => Currency::UZS_ID,
        'to_currency_id' => Currency::USD_ID,
        'from_amount' => 1270000,
        'to_amount' => 100,
    ]))],
    'cashboxes' => [ManageCashboxes::class, fn () => Cashbox::factory()->create()],
    'expense categories' => [ManageExpenseCategories::class, fn () => ExpenseCategory::factory()->create()],
    'warehouse transfers' => [ListWarehouseTransfers::class, function (): void {
        Warehouse::factory()->count(2)->create();
        GoodFactory::new()->create();
        WarehouseTransfer::withoutEvents(fn () => WarehouseTransfer::factory()->create());
    }],
    'warehouses' => [ListWarehouses::class, fn () => Warehouse::factory()->create()],
    'provinces' => [ManageProvinces::class, fn () => Province::factory()->create()],
    'regions' => [ManageRegions::class, fn () => Region::factory()->create()],
]);
