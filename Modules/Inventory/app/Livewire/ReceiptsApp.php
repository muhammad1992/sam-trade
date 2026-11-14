<?php

namespace Modules\Inventory\Livewire;

use Closure;
use Ijpatricio\Mingle\Concerns\InteractsWithMingles;
use Ijpatricio\Mingle\Contracts\HasMingles;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Livewire\Component;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Inventory\Export\InventoryTableExport;
use Modules\Inventory\Filament\Resources\ReceiptResource;
use Modules\Inventory\Livewire\Concerns\ProvidesInventoryFilters;
use Modules\Inventory\Models\Receipt;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\Good;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReceiptsApp extends Component implements HasMingles
{
    use InteractsWithMingles;
    use ProvidesInventoryFilters;

    public ?int $itemId = null;

    public ?int $warehouseId = null;

    public function component(): string
    {
        return 'Modules/Inventory/resources/js/ReceiptsApp/index.js';
    }

    public function mingleData(): array
    {
        Gate::authorize('viewAny', Receipt::class);

        $user = auth()->user();

        return [
            ...$this->filterOptions(),
            ...$this->currencyOptions(),
            'initial_filters' => ['item_id' => $this->itemId, 'warehouse_id' => $this->warehouseId],
            'today' => today()->toDateString(),
            'urls' => [
                'batch' => ReceiptResource::canCreate() ? ReceiptResource::getUrl('batch') : null,
            ],
            'can' => [
                'create' => ReceiptResource::canCreate(),
                'merge' => $user->can('Update:Receipt') && $user->can('Delete:Receipt'),
                'delete_any' => $user->can('Delete:Receipt'),
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function loadRows(string $dateFrom, string $dateTo): array
    {
        Gate::authorize('viewAny', Receipt::class);
        [$from, $to] = $this->validatedPeriod($dateFrom, $dateTo);

        return $this->rows(fn (Builder $query): Builder => $query->whereBetween('date', [$from, $to]))->all();
    }

    /**
     * @return list<array{id: int, barcode: ?string, factory_number: ?string, status: ?string}>
     */
    public function receiptDevices(int $receiptId): array
    {
        Gate::authorize('viewAny', Receipt::class);

        $receipt = Receipt::query()->findOrFail($receiptId);

        return Device::query()
            ->whereKey($receipt->activeDeviceIds())
            ->orderBy('id')
            ->get(['id', 'barcode', 'factory_number', 'status'])
            ->map(fn (Device $device): array => [
                'id' => $device->id,
                'barcode' => $device->barcode,
                'factory_number' => $device->factory_number,
                'status' => $device->status?->label(),
            ])
            ->all();
    }

    /**
     * @param  list<int>  $ids
     */
    public function exportReceipts(array $ids): BinaryFileResponse
    {
        Gate::authorize('viewAny', Receipt::class);
        Validator::make(['ids' => $ids], [
            'ids' => ['array'],
            'ids.*' => ['integer', 'distinct'],
        ])->validate();

        $rows = $this->rows(fn (Builder $query): Builder => $query->whereKey($ids))->keyBy('id');
        $exportRows = collect($ids)
            ->map(fn (int $id): ?array => $rows->get($id))
            ->filter()
            ->values()
            ->map(fn (array $row, int $index): array => [
                $index + 1,
                $row['number'],
                Carbon::parse($row['date'])->format('d.m.Y'),
                $row['warehouse_name'],
                $row['category_name'],
                $row['item_name'],
                $row['amount'],
                $row['package_breakdown'],
                $row['price'],
                $row['currency'],
                $row['total'],
                $row['note'],
            ])
            ->all();

        return Excel::download(
            new InventoryTableExport(['№', 'Документ', 'Дата', 'Склад', 'Категория', 'Товар', 'Количество', 'В коробках', 'Цена', 'Валюта', 'Сумма', 'Примечание'], $exportRows),
            'prixod-'.today()->format('Y-m-d').'.xlsx',
        );
    }

    /**
     * @param  Closure(Builder<Receipt>): Builder<Receipt>  $constrain
     * @return Collection<int, array<string, mixed>>
     */
    private function rows(Closure $constrain): Collection
    {
        $user = auth()->user();

        return $constrain(Receipt::query())
            ->with([
                'warehouse:id,name',
                'item:id,name,category_id,units_per_package,currency_id',
                'item.category:id,name',
                'item.currency:id,name',
            ])
            ->orderByDesc('date')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->map(function (Receipt $receipt) use ($user): array {
                $amount = (float) $receipt->amount;
                $unitsPerPackage = $receipt->item?->units_per_package;
                $price = $receipt->cost !== null ? (float) $receipt->cost : null;

                return [
                    'key' => (string) $receipt->id,
                    'id' => $receipt->id,
                    'number' => self::documentNumber('ПР', $receipt->id),
                    'date' => $receipt->date->toDateString(),
                    'warehouse_id' => $receipt->warehouse_id,
                    'warehouse_name' => $receipt->warehouse?->name,
                    'item_id' => $receipt->item_id,
                    'item_name' => $receipt->item?->name,
                    'category_id' => $receipt->item?->category_id,
                    'category_name' => $receipt->item?->category?->name,
                    'amount' => $amount,
                    'boxes' => $unitsPerPackage ? intdiv((int) floor($amount), $unitsPerPackage) : 0,
                    'package_breakdown' => $unitsPerPackage ? Good::formatPackageBreakdown($amount, $unitsPerPackage) : null,
                    'price' => $price,
                    'currency_id' => $receipt->item?->currency_id,
                    'currency' => $receipt->item?->currency?->name,
                    'total' => $price !== null ? round($amount * $price, 2) : null,
                    'note' => $receipt->note,
                    'edit_url' => $user->can('update', $receipt) ? ReceiptResource::getUrl('batch-edit', ['record' => $receipt]) : null,
                    'can_delete' => $user->can('delete', $receipt),
                ];
            });
    }
}
