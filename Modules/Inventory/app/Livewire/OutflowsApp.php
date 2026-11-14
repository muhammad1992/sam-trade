<?php

namespace Modules\Inventory\Livewire;

use Ijpatricio\Mingle\Concerns\InteractsWithMingles;
use Ijpatricio\Mingle\Contracts\HasMingles;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Livewire\Component;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Cash\Models\Currency;
use Modules\Inventory\Export\InventoryTableExport;
use Modules\Inventory\Filament\Resources\OutFlowResource;
use Modules\Inventory\Livewire\Concerns\ProvidesInventoryFilters;
use Modules\Inventory\Models\OutFlow;
use Modules\Trade\Filament\Resources\OrderResource\OrderResource;
use Modules\Trade\Models\Good;
use Modules\Trade\Models\OrderItem;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Склад «Расход»: manual write-offs (outflow) and sold order lines (order_items).
 */
class OutflowsApp extends Component implements HasMingles
{
    use InteractsWithMingles;
    use ProvidesInventoryFilters;

    public const TYPE_SALE = 'sale';

    public const TYPE_WRITEOFF = 'writeoff';

    public ?int $itemId = null;

    public ?int $warehouseId = null;

    public function component(): string
    {
        return 'Modules/Inventory/resources/js/OutflowsApp/index.js';
    }

    public function mingleData(): array
    {
        Gate::authorize('viewAny', OutFlow::class);

        return [
            ...$this->filterOptions(),
            ...$this->currencyOptions(),
            'initial_filters' => ['item_id' => $this->itemId, 'warehouse_id' => $this->warehouseId],
            'today' => today()->toDateString(),
            'can' => [
                'create' => OutFlowResource::canCreate(),
                'delete_any' => auth()->user()->can('Delete:OutFlow'),
            ],
        ];
    }

    /**
     * Rows of the period plus a compact copy of the equally long period before it (for trends).
     *
     * @return array{rows: list<array<string, mixed>>, previous: list<array{type: string, warehouse_id: int, item_id: int, category_id: ?int, amount: float}>}
     */
    public function loadRows(string $dateFrom, string $dateTo): array
    {
        Gate::authorize('viewAny', OutFlow::class);
        [$from, $to] = $this->validatedPeriod($dateFrom, $dateTo);

        $days = (int) Carbon::parse($from)->diffInDays(Carbon::parse($to)) + 1;
        $previousTo = Carbon::parse($from)->subDay();
        $previousFrom = $previousTo->copy()->subDays($days - 1);

        return [
            'rows' => $this->periodRows($from, $to)->all(),
            'previous' => $this->periodRows($previousFrom->toDateString(), $previousTo->toDateString())
                ->map(fn (array $row): array => [
                    'type' => $row['type'],
                    'warehouse_id' => $row['warehouse_id'],
                    'item_id' => $row['item_id'],
                    'category_id' => $row['category_id'],
                    'amount' => $row['amount'],
                ])
                ->all(),
        ];
    }

    /**
     * @param  list<string>  $keys
     */
    public function exportOutflows(array $keys): BinaryFileResponse
    {
        Gate::authorize('viewAny', OutFlow::class);
        Validator::make(['keys' => $keys], [
            'keys' => ['array'],
            'keys.*' => ['string', 'distinct', 'regex:/^(sale|writeoff)-\d+$/'],
        ])->validate();

        $ids = collect($keys)
            ->map(fn (string $key): array => explode('-', $key))
            ->groupBy(0)
            ->map(fn (Collection $parts): array => $parts->pluck(1)->map(fn (string $id): int => (int) $id)->all());

        $rows = $this->formatWriteoffs($this->writeoffQuery()->whereKey($ids->get(self::TYPE_WRITEOFF, [])))
            ->concat($this->formatSales($this->saleQuery()->whereKey($ids->get(self::TYPE_SALE, []))))
            ->keyBy('key');

        $exportRows = collect($keys)
            ->map(fn (string $key): ?array => $rows->get($key))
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
                $row['price'],
                $row['currency'],
                $row['total'],
                $row['note'],
                $row['type'] === self::TYPE_SALE ? 'Продажа' : 'Списание',
            ])
            ->all();

        return Excel::download(
            new InventoryTableExport(['№', 'Документ', 'Дата', 'Склад', 'Категория', 'Товар', 'Количество', 'Цена', 'Валюта', 'Сумма', 'Примечание', 'Тип'], $exportRows),
            'rasxod-'.today()->format('Y-m-d').'.xlsx',
        );
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function periodRows(string $from, string $to): Collection
    {
        return $this->formatWriteoffs($this->writeoffQuery()->whereBetween('date', [$from, $to]))
            ->concat($this->formatSales($this->saleQuery()
                ->whereHas('order', fn (Builder $query): Builder => $query->whereBetween('date', [$from, $to]))))
            ->sortBy([['date', 'desc'], ['created_at', 'desc'], ['id', 'desc']])
            ->values();
    }

    /**
     * @return Builder<OutFlow>
     */
    private function writeoffQuery(): Builder
    {
        return OutFlow::query()->with([
            'warehouse:id,name',
            'item:id,name,category_id,cost,currency_id',
            'item.category:id,name',
            'item.currency:id,name',
        ]);
    }

    /**
     * @return Builder<OrderItem>
     */
    private function saleQuery(): Builder
    {
        return OrderItem::query()
            ->whereHas('order', fn (Builder $query): Builder => $query->withoutTrashed()->whereNotNull('date'))
            ->with([
                'order:id,date,currency_id,note,created_at,deleted_at',
                'warehouse:id,name',
                'item:id,name,category_id',
                'item.category:id,name',
            ]);
    }

    /**
     * @param  Builder<OutFlow>  $query
     * @return Collection<int, array<string, mixed>>
     */
    private function formatWriteoffs(Builder $query): Collection
    {
        $user = auth()->user();

        return $query->get()->map(function (OutFlow $outflow) use ($user): array {
            $price = $outflow->item?->cost !== null ? (float) $outflow->item->cost : null;

            return $this->row(
                type: self::TYPE_WRITEOFF,
                id: $outflow->id,
                number: self::documentNumber('РС', $outflow->id),
                date: $outflow->date->toDateString(),
                createdAt: $outflow->created_at?->toIso8601String(),
                warehouseId: $outflow->warehouse_id,
                warehouseName: $outflow->warehouse?->name,
                item: $outflow->item,
                amount: (float) $outflow->amount,
                price: $price,
                currencyId: $outflow->item?->currency_id,
                currency: $outflow->item?->currency?->name,
                note: $outflow->note,
                extra: [
                    'view_url' => null,
                    'can_update' => $user->can('update', $outflow),
                    'can_delete' => $user->can('delete', $outflow),
                ],
            );
        });
    }

    /**
     * @param  Builder<OrderItem>  $query
     * @return Collection<int, array<string, mixed>>
     */
    private function formatSales(Builder $query): Collection
    {
        $currencies = Currency::query()->pluck('name', 'id');
        $orderUrls = [];

        return $query->get()->map(function (OrderItem $orderItem) use ($currencies, &$orderUrls): array {
            $order = $orderItem->order;
            $orderUrls[$order->id] ??= OrderResource::canView($order) ? OrderResource::getUrl('view', ['record' => $order]) : false;

            return $this->row(
                type: self::TYPE_SALE,
                id: $orderItem->id,
                number: self::documentNumber('ЗК', $order->id),
                date: $order->date->toDateString(),
                createdAt: $order->created_at?->toIso8601String(),
                warehouseId: $orderItem->warehouse_id,
                warehouseName: $orderItem->warehouse?->name,
                item: $orderItem->item,
                amount: (float) $orderItem->amount,
                price: (float) $orderItem->price,
                currencyId: $order->currency_id,
                currency: $currencies->get($order->currency_id),
                note: $order->note,
                extra: [
                    'order_id' => $order->id,
                    'view_url' => $orderUrls[$order->id] ?: null,
                    'can_update' => false,
                    'can_delete' => false,
                ],
            );
        });
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function row(
        string $type,
        int $id,
        string $number,
        string $date,
        ?string $createdAt,
        int $warehouseId,
        ?string $warehouseName,
        ?Good $item,
        float $amount,
        ?float $price,
        ?int $currencyId,
        ?string $currency,
        ?string $note,
        array $extra,
    ): array {
        return [
            'key' => $type.'-'.$id,
            'id' => $id,
            'type' => $type,
            'number' => $number,
            'date' => $date,
            'created_at' => $createdAt,
            'warehouse_id' => $warehouseId,
            'warehouse_name' => $warehouseName,
            'item_id' => $item?->id,
            'item_name' => $item?->name,
            'category_id' => $item?->category_id,
            'category_name' => $item?->category?->name,
            'amount' => $amount,
            'price' => $price,
            'currency_id' => $currencyId,
            'currency' => $currency,
            'total' => $price !== null ? round($amount * $price, 2) : null,
            'note' => $note,
            ...$extra,
        ];
    }
}
