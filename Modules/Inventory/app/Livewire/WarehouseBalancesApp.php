<?php

namespace Modules\Inventory\Livewire;

use Ijpatricio\Mingle\Concerns\InteractsWithMingles;
use Ijpatricio\Mingle\Contracts\HasMingles;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Livewire\Component;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Inventory\Enums\StockAvailability;
use Modules\Inventory\Export\InventoryTableExport;
use Modules\Inventory\Filament\Resources\OutFlowResource;
use Modules\Inventory\Filament\Resources\ReceiptResource;
use Modules\Inventory\Livewire\Concerns\ProvidesInventoryFilters;
use Modules\Inventory\Models\WarehouseBalance;
use Modules\Trade\Models\Good;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class WarehouseBalancesApp extends Component implements HasMingles
{
    use InteractsWithMingles;
    use ProvidesInventoryFilters;

    public function component(): string
    {
        return 'Modules/Inventory/resources/js/WarehouseBalancesApp/index.js';
    }

    public function mingleData(): array
    {
        Gate::authorize('viewAny', WarehouseBalance::class);

        return [
            ...$this->filterOptions(),
            'rows' => $this->rows()->all(),
            'urls' => [
                'receipts' => ReceiptResource::canViewAny() ? ReceiptResource::getUrl() : null,
                'outflows' => OutFlowResource::canViewAny() ? OutFlowResource::getUrl() : null,
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function loadRows(): array
    {
        Gate::authorize('viewAny', WarehouseBalance::class);

        return $this->rows()->all();
    }

    /**
     * @param  list<string>  $keys
     */
    public function exportBalances(array $keys): BinaryFileResponse
    {
        Gate::authorize('viewAny', WarehouseBalance::class);
        Validator::make(['keys' => $keys], [
            'keys' => ['array'],
            'keys.*' => ['string', 'distinct', 'regex:/^\d+-\d+$/'],
        ])->validate();

        $rows = $this->rows()->keyBy('key');
        $exportRows = collect($keys)
            ->map(fn (string $key): ?array => $rows->get($key))
            ->filter()
            ->values()
            ->map(fn (array $row, int $index): array => [
                $index + 1,
                $row['category_name'],
                $row['item_name'],
                $row['amount'],
                $row['package_breakdown'],
                $row['warehouse_name'],
                StockAvailability::from($row['status'])->label(),
            ])
            ->all();

        return Excel::download(
            new InventoryTableExport(['№', 'Категория', 'Товар', 'Остаток', 'В коробках', 'Склад', 'Статус'], $exportRows),
            'ostatok-'.today()->format('Y-m-d').'.xlsx',
        );
    }

    /**
     * Latest balance of every product in every warehouse.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function rows(): Collection
    {
        $latestBalances = WarehouseBalance::query()
            ->select(['warehouse_id', 'item_id', 'amount'])
            ->selectRaw('ROW_NUMBER() OVER (PARTITION BY warehouse_id, item_id ORDER BY date DESC) AS rn');

        return WarehouseBalance::query()
            ->fromSub($latestBalances, 'warehouse_balances')
            ->join('warehouses', 'warehouses.id', '=', 'warehouse_balances.warehouse_id')
            ->join('goods', 'goods.id', '=', 'warehouse_balances.item_id')
            ->leftJoin('good_categories', 'good_categories.id', '=', 'goods.category_id')
            ->where('warehouse_balances.rn', 1)
            ->orderBy('goods.sort_order')
            ->orderBy('goods.name')
            ->orderBy('warehouses.name')
            ->get([
                'warehouse_balances.warehouse_id',
                'warehouse_balances.item_id',
                'warehouse_balances.amount',
                'warehouses.name as warehouse_name',
                'goods.name as item_name',
                'goods.category_id',
                'goods.units_per_package',
                'goods.min_stock',
                'good_categories.name as category_name',
            ])
            ->map(function (WarehouseBalance $balance): array {
                $amount = (float) $balance->amount;
                $unitsPerPackage = $balance->units_per_package !== null ? (int) $balance->units_per_package : null;
                $minStock = $balance->min_stock !== null ? (int) $balance->min_stock : null;

                return [
                    'key' => $balance->warehouse_id.'-'.$balance->item_id,
                    'warehouse_id' => (int) $balance->warehouse_id,
                    'warehouse_name' => $balance->warehouse_name,
                    'item_id' => (int) $balance->item_id,
                    'item_name' => $balance->item_name,
                    'category_id' => $balance->category_id !== null ? (int) $balance->category_id : null,
                    'category_name' => $balance->category_name,
                    'amount' => $amount,
                    'units_per_package' => $unitsPerPackage,
                    'min_stock' => $minStock,
                    'package_breakdown' => $unitsPerPackage && $amount > 0 ? Good::formatPackageBreakdown($amount, $unitsPerPackage) : null,
                    'status' => StockAvailability::for($amount, $minStock)->value,
                ];
            });
    }
}
