<?php

namespace Modules\Trade\Livewire;

use App\Export\TableExport;
use Ijpatricio\Mingle\Concerns\InteractsWithMingles;
use Ijpatricio\Mingle\Contracts\HasMingles;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Livewire\Component;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Cash\Models\Currency;
use Modules\Inventory\Enums\StockAvailability;
use Modules\Inventory\Filament\Resources\OutFlowResource;
use Modules\Inventory\Filament\Resources\ReceiptResource;
use Modules\Inventory\Models\WarehouseBalance;
use Modules\Trade\Filament\Resources\GoodResource\GoodResource;
use Modules\Trade\Models\Good;
use Modules\Trade\Models\GoodCategory;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class GoodsApp extends Component implements HasMingles
{
    use InteractsWithMingles;

    public function component(): string
    {
        return 'Modules/Trade/resources/js/GoodsApp/index.js';
    }

    public function mingleData(): array
    {
        Gate::authorize('viewAny', Good::class);

        $user = auth()->user();

        return [
            'categories' => GoodCategory::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'name'])->toArray(),
            'currencies' => Currency::query()->orderBy('id')->get(['id', 'name'])->toArray(),
            'base_currency_id' => Currency::UZS_ID,
            'rows' => $this->rows()->all(),
            'urls' => [
                'receipts' => ReceiptResource::canViewAny() ? ReceiptResource::getUrl() : null,
                'outflows' => OutFlowResource::canViewAny() ? OutFlowResource::getUrl() : null,
            ],
            'can' => [
                'create' => GoodResource::canCreate(),
                'delete_any' => $user->can('Delete:Good'),
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function loadRows(): array
    {
        Gate::authorize('viewAny', Good::class);

        return $this->rows()->all();
    }

    public function toggleStatus(int $goodId, bool $status): bool
    {
        $good = Good::query()->findOrFail($goodId);

        Gate::authorize('update', $good);

        $good->update(['status' => $status]);

        return (bool) $good->status;
    }

    /**
     * @param  list<int>  $ids
     */
    public function exportGoods(array $ids): BinaryFileResponse
    {
        Gate::authorize('viewAny', Good::class);
        Validator::make(['ids' => $ids], [
            'ids' => ['array'],
            'ids.*' => ['integer', 'distinct'],
        ])->validate();

        $rows = $this->rows()->keyBy('id');
        $exportRows = collect($ids)
            ->map(fn (int $id): ?array => $rows->get($id))
            ->filter()
            ->values()
            ->map(fn (array $row, int $index): array => [
                $index + 1,
                $row['id'],
                $row['category_name'],
                $row['name'],
                $row['currency'],
                $row['cost'],
                $row['price'],
                $row['stock'],
                $row['package_breakdown'],
                $row['min_stock'],
                StockAvailability::from($row['availability'])->label(),
                $row['description'],
                $row['status'] ? 'Да' : 'Нет',
            ])
            ->all();

        return Excel::download(
            new TableExport(
                ['№', 'ID', 'Категория', 'Название', 'Валюта', 'Себестоимость', 'Цена', 'Остаток', 'В коробках', 'Мин. остаток', 'Наличие', 'Описание', 'Активен'],
                $exportRows,
            ),
            'tovary-'.today()->format('Y-m-d').'.xlsx',
        );
    }

    /**
     * Every good with its current stock: the latest balance of each warehouse summed up.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function rows(): Collection
    {
        $user = auth()->user();
        $stockByGood = $this->latestBalances()->groupBy('item_id');

        return Good::query()
            ->with(['category:id,name', 'currency:id,name'])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(function (Good $good) use ($stockByGood, $user): array {
                $warehouses = ($stockByGood->get($good->id) ?? collect())
                    ->map(fn (WarehouseBalance $balance): array => [
                        'id' => (int) $balance->warehouse_id,
                        'name' => $balance->warehouse_name,
                        'amount' => (float) $balance->amount,
                    ])
                    ->values();
                $stock = (float) $warehouses->sum('amount');
                $unitsPerPackage = $good->units_per_package;

                return [
                    'id' => $good->id,
                    'name' => $good->name,
                    'description' => $good->description,
                    'category_id' => $good->category_id,
                    'category_name' => $good->category?->name,
                    'currency_id' => $good->currency_id,
                    'currency' => $good->currency?->name,
                    'cost' => $good->cost !== null ? (float) $good->cost : null,
                    'price' => $good->price !== null ? (float) $good->price : null,
                    'status' => (bool) $good->status,
                    'units_per_package' => $unitsPerPackage,
                    'min_stock' => $good->min_stock,
                    'stock' => $stock,
                    'boxes' => $unitsPerPackage && $stock > 0 ? intdiv((int) floor($stock), $unitsPerPackage) : null,
                    'package_breakdown' => $unitsPerPackage && $stock > 0 ? Good::formatPackageBreakdown($stock, $unitsPerPackage) : null,
                    'availability' => StockAvailability::for($stock, $good->min_stock)->value,
                    'warehouses' => $warehouses->all(),
                    'can_update' => $user->can('update', $good),
                    'can_delete' => $user->can('delete', $good),
                ];
            });
    }

    /**
     * @return Collection<int, WarehouseBalance>
     */
    private function latestBalances(): Collection
    {
        $latestBalances = WarehouseBalance::query()
            ->select(['warehouse_id', 'item_id', 'amount'])
            ->selectRaw('ROW_NUMBER() OVER (PARTITION BY warehouse_id, item_id ORDER BY date DESC) AS rn');

        return WarehouseBalance::query()
            ->fromSub($latestBalances, 'warehouse_balances')
            ->join('warehouses', 'warehouses.id', '=', 'warehouse_balances.warehouse_id')
            ->where('warehouse_balances.rn', 1)
            ->orderBy('warehouses.name')
            ->get(['warehouse_balances.warehouse_id', 'warehouse_balances.item_id', 'warehouse_balances.amount', 'warehouses.name as warehouse_name']);
    }
}
