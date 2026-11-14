<?php

namespace Modules\Trade\Livewire;

use App\Export\TableExport;
use Ijpatricio\Mingle\Concerns\InteractsWithMingles;
use Ijpatricio\Mingle\Contracts\HasMingles;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Trade\Filament\Resources\CustomerResource\CustomerResource;
use Modules\Trade\Filament\Resources\OrderResource\OrderResource;
use Modules\Trade\Filament\Resources\Payments\PaymentResource;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\Good;
use Modules\Trade\Models\Order;
use Modules\Trade\Models\OrderChange;
use Modules\Trade\Models\OrderItem;
use Modules\Trade\Models\OrderPayment;
use Modules\Trade\Models\PaymentAllocation;
use Modules\Trade\Services\OrderService;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class OrderViewApp extends Component implements HasMingles
{
    use InteractsWithMingles;

    public const PAYMENT_ORDER = 'order';

    public const PAYMENT_ACCOUNT = 'account';

    public const PAYMENT_CHANGE = 'change';

    #[Locked]
    public int $orderId;

    public function component(): string
    {
        return 'Modules/Trade/resources/js/OrderViewApp/index.js';
    }

    public function mingleData(): array
    {
        $order = $this->order();
        $user = auth()->user();
        $customer = $order->customer;

        return [
            'order' => [
                'id' => $order->id,
                'number' => 'Заказ #'.$order->id,
                'date' => $order->date->toDateString(),
                'created_at' => $order->created_at?->format('Y-m-d H:i'),
                'updated_at' => $order->updated_at?->format('Y-m-d H:i'),
                'status' => $order->status?->value,
                'status_label' => $order->status?->label(),
                'note' => $order->note,
                'delivery_information' => $order->delivery_information,
                'currency' => $order->currency?->name,
                'warehouses' => collect([$order->warehouse?->name])
                    ->merge($order->items->map(fn (OrderItem $item): ?string => $item->warehouse?->name))
                    ->filter()
                    ->unique()
                    ->values()
                    ->all(),
                'total_amount' => (float) $order->total_amount,
                'discount' => (float) $order->discount,
                'total' => (float) $order->total_amount - (float) $order->discount,
                'paid' => (float) $order->paid_amount,
                'paid_from_account' => $order->customer_id ? app(OrderService::class)->calculatePaidFromCustomerAccount($order) : 0.0,
                'debt' => (float) $order->remaining_amount,
            ],
            'customer' => $customer ? [
                'name' => $customer->name,
                'phone' => $customer->phone,
                'inn' => array_values($customer->inn ?? []),
                'address' => $customer->address,
                'note' => $customer->note,
                'url' => CustomerResource::canView($customer) ? CustomerResource::getUrl('view', ['record' => $customer]) : null,
            ] : null,
            'items' => $this->items($order),
            'payments' => $this->payments($order),
            'devices' => $this->devices($order),
            'urls' => [
                'index' => OrderResource::getUrl('index'),
                'edit' => $user->can('update', $order) ? OrderResource::getUrl('barcode-edit', ['record' => $order]) : null,
                'receipt' => route('orders.receipt', $order),
            ],
            'can' => [
                'delete' => $user->can('delete', $order),
            ],
        ];
    }

    public function exportOrder(): BinaryFileResponse
    {
        $order = $this->order();
        $items = collect($this->items($order));
        $rows = $items
            ->map(fn (array $item, int $index): array => [
                $index + 1,
                (string) $item['category'],
                $item['good'],
                $item['amount'],
                (string) $item['package_breakdown'],
                $item['price'],
                $item['sum'],
            ])
            ->push(['', '', 'Итого', $items->sum('amount'), '', '', $items->sum('sum')])
            ->all();

        return Excel::download(
            new TableExport(['№', 'Категория', 'Товар', 'Кол-во', 'В коробках', 'Цена', 'Сумма'], $rows),
            'prodazha-'.$order->id.'.xlsx',
        );
    }

    private function order(): Order
    {
        $order = Order::query()
            ->with([
                'customer',
                'currency:id,name',
                'warehouse:id,name',
                'items' => fn ($query) => $query->orderBy('id'),
                'items.item:id,name,category_id,units_per_package',
                'items.item.category:id,name',
                'items.warehouse:id,name',
                'items.devices:id,barcode,model_id,status',
                'items.devices.model:id,name',
                'payments.cashbox:id,name',
                'payments.currency:id,name',
                'changes.cashbox:id,name',
                'changes.currency:id,name',
            ])
            ->findOrFail($this->orderId);

        Gate::authorize('view', $order);

        return $order;
    }

    /**
     * @return list<array{id: int, category: ?string, good: string, amount: float, package_breakdown: ?string, price: float, sum: float}>
     */
    private function items(Order $order): array
    {
        return $order->items
            ->map(fn (OrderItem $item): array => [
                'id' => $item->id,
                'category' => $item->item?->category?->name,
                'good' => $item->item?->name ?? '—',
                'amount' => (float) $item->amount,
                'package_breakdown' => $item->item?->units_per_package
                    ? Good::formatPackageBreakdown($item->amount, $item->item->units_per_package)
                    : null,
                'price' => (float) $item->price,
                'sum' => round((float) $item->amount * (float) $item->price, 2),
            ])
            ->values()
            ->all();
    }

    /**
     * Payments made for the order, customer payments the FIFO allocation spent on it, and the change returned;
     * within a day the customer pays first and gets the change back last.
     *
     * @return list<array<string, mixed>>
     */
    private function payments(Order $order): array
    {
        $user = auth()->user();
        $paymentUrl = fn (?OrderPayment $payment): ?string => $payment && $user->can('view', $payment)
            ? PaymentResource::getUrl('view', ['record' => $payment])
            : null;

        $direct = $order->payments->map(fn (OrderPayment $payment): array => [
            'key' => 'payment-'.$payment->id,
            'kind' => self::PAYMENT_ORDER,
            'date' => $payment->date->toDateString(),
            'payment_id' => $payment->id,
            'payment_url' => $paymentUrl($payment),
            'cashbox' => $payment->cashbox?->name,
            'amount' => (float) $payment->amount,
            'currency' => $payment->currency?->name,
            'note' => $payment->note,
        ]);

        $fromAccount = PaymentAllocation::query()
            ->where('order_id', $order->id)
            ->whereIn('allocation_type', ['payment', 'credit'])
            ->whereHas('payment', fn ($query) => $query->where(fn ($query) => $query->whereNull('order_id')->orWhere('order_id', '!=', $order->id)))
            ->with(['payment.cashbox:id,name', 'currency:id,name'])
            ->orderBy('allocation_date')
            ->orderBy('id')
            ->get()
            ->map(fn (PaymentAllocation $allocation): array => [
                'key' => 'allocation-'.$allocation->id,
                'kind' => self::PAYMENT_ACCOUNT,
                'date' => $allocation->payment?->date?->toDateString() ?? $allocation->allocation_date?->toDateString(),
                'payment_id' => $allocation->payment_id,
                'payment_url' => $paymentUrl($allocation->payment),
                'cashbox' => $allocation->payment?->cashbox?->name,
                'amount' => (float) $allocation->amount,
                'currency' => $allocation->currency?->name,
                'note' => $allocation->payment?->note,
            ]);

        $changes = $order->changes->map(fn (OrderChange $change): array => [
            'key' => 'change-'.$change->id,
            'kind' => self::PAYMENT_CHANGE,
            'date' => $change->date->toDateString(),
            'payment_id' => null,
            'payment_url' => null,
            'cashbox' => $change->cashbox?->name,
            'amount' => (float) $change->amount,
            'currency' => $change->currency?->name,
            'note' => null,
        ]);

        $kindOrder = [self::PAYMENT_ACCOUNT, self::PAYMENT_ORDER, self::PAYMENT_CHANGE];

        return $direct->concat($fromAccount)->concat($changes)
            ->sortBy([
                ['date', 'asc'],
                fn (array $a, array $b): int => array_search($a['kind'], $kindOrder, true) <=> array_search($b['kind'], $kindOrder, true),
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array{id: int, barcode: string, good: ?string, status: ?string}>
     */
    private function devices(Order $order): array
    {
        return $order->items
            ->flatMap(fn (OrderItem $item) => $item->devices)
            ->unique('id')
            ->sortBy('barcode')
            ->map(fn (Device $device): array => [
                'id' => $device->id,
                'barcode' => (string) $device->barcode,
                'good' => $device->model?->name,
                'status' => $device->status?->label(),
            ])
            ->values()
            ->all();
    }
}
