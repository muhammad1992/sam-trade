<?php

namespace Modules\Trade\Livewire;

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
use Modules\Cash\Models\Cashbox;
use Modules\Inventory\Export\InventoryTableExport;
use Modules\Inventory\Livewire\Concerns\ProvidesInventoryFilters;
use Modules\Trade\Enums\OrderStatusesEnum;
use Modules\Trade\Filament\Resources\CustomerResource\CustomerResource;
use Modules\Trade\Filament\Resources\OrderResource\OrderResource;
use Modules\Trade\Models\Customer;
use Modules\Trade\Models\Order;
use Modules\Trade\Models\OrderItem;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class OrdersApp extends Component implements HasMingles
{
    use InteractsWithMingles;
    use ProvidesInventoryFilters;

    public ?int $initialStatus = null;

    public function component(): string
    {
        return 'Modules/Trade/resources/js/OrdersApp/index.js';
    }

    public function mingleData(): array
    {
        Gate::authorize('viewAny', Order::class);

        return [
            ...$this->filterOptions(),
            ...$this->currencyOptions(),
            'customers' => Customer::query()->orderBy('name')->get(['id', 'name'])->toArray(),
            'cashboxes' => Cashbox::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'name'])->toArray(),
            'statuses' => collect(OrderStatusesEnum::cases())
                ->map(fn (OrderStatusesEnum $status): array => ['value' => $status->value, 'label' => $status->label()])
                ->all(),
            'initial_status' => $this->initialStatus,
            'today' => today()->toDateString(),
            'urls' => [
                'create' => OrderResource::canCreate() ? OrderResource::getUrl('barcode-create') : null,
            ],
            'can' => [
                'delete_any' => auth()->user()->can('Delete:Order'),
            ],
        ];
    }

    /**
     * Sales dated within the period plus the number of sales in the equally long period before it.
     *
     * @return array{rows: list<array<string, mixed>>, previous_count: int}
     */
    public function loadRows(string $dateFrom, string $dateTo): array
    {
        Gate::authorize('viewAny', Order::class);
        [$from, $to] = $this->validatedPeriod($dateFrom, $dateTo);
        $days = Carbon::parse($from)->diffInDays(Carbon::parse($to)) + 1;

        return [
            'rows' => $this->rows(fn (Builder $query): Builder => $query->whereBetween('date', [$from, $to]))->all(),
            'previous_count' => Order::query()
                ->whereBetween('date', [Carbon::parse($from)->subDays($days)->toDateString(), Carbon::parse($from)->subDay()->toDateString()])
                ->count(),
        ];
    }

    /**
     * @param  list<int>  $ids  order ids in the order they are shown
     */
    public function exportOrders(array $ids): BinaryFileResponse
    {
        Gate::authorize('viewAny', Order::class);
        Validator::make(['ids' => $ids], ['ids' => ['array'], 'ids.*' => ['integer', 'distinct']])->validate();

        $rows = $this->rows(fn (Builder $query): Builder => $query->whereKey($ids))->keyBy('id');
        $exportRows = collect($ids)
            ->map(fn (int $id): ?array => $rows->get($id))
            ->filter()
            ->values()
            ->map(fn (array $row, int $index): array => [
                $index + 1,
                $row['number'],
                Carbon::parse($row['date'])->format('d.m.Y').($row['time'] ? ' '.$row['time'] : ''),
                (string) $row['customer_name'],
                $row['total'],
                $row['paid'],
                $row['debt'],
                (string) $row['currency'],
                $row['positions'],
                $row['quantity'],
                $row['status_label'],
                collect($row['products'])->map(fn (array $product): string => $product['name'].' — '.$product['amount'].' шт')->implode('; '),
            ])
            ->all();

        return Excel::download(
            new InventoryTableExport(['№', 'Заказ', 'Дата', 'Клиент', 'Сумма', 'Оплачено', 'Долг', 'Валюта', 'Товары', 'Количество', 'Статус', 'Состав'], $exportRows),
            'prodazhi-'.today()->format('Y-m-d').'.xlsx',
        );
    }

    /**
     * @param  Closure(Builder<Order>): Builder<Order>  $constrain
     * @return Collection<int, array<string, mixed>>
     */
    private function rows(Closure $constrain): Collection
    {
        $user = auth()->user();
        $canCreate = OrderResource::canCreate();

        return $constrain(Order::query())
            ->with([
                'customer:id,name',
                'currency:id,name',
                'items:id,order_id,item_id,warehouse_id,amount',
                'items.item:id,name,category_id',
                'items.warehouse:id,name',
                'payments:id,order_id,cashbox_id',
            ])
            ->orderByDesc('date')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->map(function (Order $order) use ($user, $canCreate): array {
                $canUpdate = $user->can('update', $order);
                $total = (float) $order->total_amount - (float) $order->discount;

                return [
                    'key' => (string) $order->id,
                    'id' => $order->id,
                    'number' => 'Заказ #'.$order->id,
                    'date' => $order->date->toDateString(),
                    'time' => $order->created_at?->format('H:i'),
                    'customer_id' => $order->customer_id,
                    'customer_name' => $order->customer?->name,
                    'customer_url' => $order->customer && CustomerResource::canView($order->customer) ? CustomerResource::getUrl('view', ['record' => $order->customer]) : null,
                    'total' => $total,
                    'paid' => (float) $order->paid_amount,
                    'debt' => (float) $order->remaining_amount,
                    'currency_id' => $order->currency_id,
                    'currency' => $order->currency?->name,
                    'payment_status' => $order->payment_status ?? 'unpaid',
                    'positions' => $order->items->count(),
                    'quantity' => (float) $order->items->sum('amount'),
                    'products' => $order->items
                        ->groupBy('item_id')
                        ->map(fn (Collection $items): array => ['name' => $items->first()->item?->name ?? '—', 'amount' => (float) $items->sum('amount')])
                        ->values()
                        ->all(),
                    'item_ids' => $order->items->pluck('item_id')->unique()->values()->all(),
                    'category_ids' => $order->items->pluck('item.category_id')->filter()->unique()->values()->all(),
                    'warehouses' => $order->items->map(fn (OrderItem $item): ?string => $item->warehouse?->name)->filter()->unique()->values()->all(),
                    'cashbox_ids' => $order->payments->pluck('cashbox_id')->filter()->unique()->values()->all(),
                    'status' => $order->status?->value,
                    'status_label' => $order->status?->label(),
                    'note' => $order->note,
                    'view_url' => $user->can('view', $order) ? OrderResource::getUrl('view', ['record' => $order]) : null,
                    'edit_url' => $canUpdate ? OrderResource::getUrl('barcode-edit', ['record' => $order]) : null,
                    'copy_url' => $canCreate ? OrderResource::getUrl('barcode-create', ['copy' => $order->id]) : null,
                    'receipt_url' => route('orders.receipt', $order),
                    'can_delete' => $user->can('delete', $order),
                ];
            });
    }
}
