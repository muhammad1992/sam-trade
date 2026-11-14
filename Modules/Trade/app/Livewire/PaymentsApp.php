<?php

namespace Modules\Trade\Livewire;

use App\Export\TableExport;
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
use Modules\Inventory\Livewire\Concerns\ProvidesInventoryFilters;
use Modules\Trade\Filament\Resources\CustomerResource\CustomerResource;
use Modules\Trade\Filament\Resources\OrderResource\OrderResource;
use Modules\Trade\Filament\Resources\Payments\PaymentResource;
use Modules\Trade\Livewire\Concerns\SavesPaymentsFromDialog;
use Modules\Trade\Models\Customer;
use Modules\Trade\Models\OrderPayment;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PaymentsApp extends Component implements HasMingles
{
    use InteractsWithMingles;
    use ProvidesInventoryFilters;
    use SavesPaymentsFromDialog;

    public const KIND_ORDER = 'order';

    public const KIND_PREPAYMENT = 'prepayment';

    public const KIND_DEBT = 'debt';

    public function component(): string
    {
        return 'Modules/Trade/resources/js/PaymentsApp/index.js';
    }

    public function mingleData(): array
    {
        Gate::authorize('viewAny', OrderPayment::class);

        return [
            ...$this->currencyOptions(),
            ...$this->paymentDialogOptions(),
            'customers' => Customer::query()->orderBy('name')->get(['id', 'name'])->toArray(),
            'can' => [
                'create' => PaymentResource::canCreate(),
                'update' => auth()->user()->can('Update:OrderPayment'),
                'delete_any' => auth()->user()->can('Delete:OrderPayment'),
            ],
        ];
    }

    /**
     * Payments dated within the period plus the number of payments in the equally long period before it.
     *
     * @return array{rows: list<array<string, mixed>>, previous_count: int}
     */
    public function loadRows(string $dateFrom, string $dateTo): array
    {
        Gate::authorize('viewAny', OrderPayment::class);
        [$from, $to] = $this->validatedPeriod($dateFrom, $dateTo);

        return [
            'rows' => $this->rows(fn (Builder $query): Builder => $query->whereBetween('date', [$from, $to]))->all(),
            'previous_count' => OrderPayment::query()
                ->whereBetween('date', self::previousPeriod($from, $to))
                ->count(),
        ];
    }

    /**
     * @param  list<int>  $ids  payment ids in the order they are shown
     */
    public function exportPayments(array $ids): BinaryFileResponse
    {
        Gate::authorize('viewAny', OrderPayment::class);
        Validator::make(['ids' => $ids], ['ids' => ['array'], 'ids.*' => ['integer', 'distinct']])->validate();

        $rows = $this->rows(fn (Builder $query): Builder => $query->whereKey($ids))->keyBy('id');
        $exportRows = collect($ids)
            ->map(fn (int $id): ?array => $rows->get($id))
            ->filter()
            ->values()
            ->map(fn (array $row, int $index): array => [
                $index + 1,
                $row['id'],
                Carbon::parse($row['date'])->format('d.m.Y'),
                (string) $row['customer_name'],
                $row['order_id'] ? 'Заказ #'.$row['order_id'] : '',
                $row['amount'],
                (string) $row['currency'],
                (string) $row['cashbox_name'],
                (string) $row['note'],
            ])
            ->all();

        return Excel::download(
            new TableExport(['№', 'Платёж', 'Дата', 'Клиент', 'Заказ', 'Сумма', 'Валюта', 'Касса', 'Описание'], $exportRows),
            'platezhi-'.today()->format('Y-m-d').'.xlsx',
        );
    }

    /**
     * @param  Closure(Builder<OrderPayment>): Builder<OrderPayment>  $constrain
     * @return Collection<int, array<string, mixed>>
     */
    private function rows(Closure $constrain): Collection
    {
        $user = auth()->user();

        return $constrain(OrderPayment::query())
            ->with(['customer:id,name', 'order:id,customer_id', 'order.customer:id,name', 'cashbox:id,name,category_id', 'currency:id,name'])
            ->withCount('allocations')
            ->orderByDesc('date')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->map(function (OrderPayment $payment) use ($user): array {
                $customer = $payment->customer ?? $payment->order?->customer;

                return [
                    'key' => (string) $payment->id,
                    'id' => $payment->id,
                    'date' => $payment->date->toDateString(),
                    'customer_id' => $customer?->id,
                    'customer_name' => $customer?->name,
                    'customer_url' => $customer && CustomerResource::canView($customer) ? CustomerResource::getUrl('view', ['record' => $customer]) : null,
                    'order_id' => $payment->order_id,
                    'order_url' => $payment->order_id ? OrderResource::getUrl('view', ['record' => $payment->order_id]) : null,
                    'kind' => $this->kind($payment),
                    'amount' => (float) $payment->amount,
                    'amount_uzs' => $payment->amount_uzs !== null ? (float) $payment->amount_uzs : null,
                    'currency_id' => $payment->currency_id,
                    'currency' => $payment->currency?->name,
                    'exchange_rate' => $payment->exchange_rate,
                    'cashbox_id' => $payment->cashbox_id,
                    'cashbox_name' => $payment->cashbox?->name,
                    'cashbox_category_id' => $payment->cashbox?->category_id,
                    'note' => $payment->note,
                    'view_url' => $user->can('view', $payment) ? PaymentResource::getUrl('view', ['record' => $payment]) : null,
                    'can_update' => $user->can('update', $payment),
                    'can_delete' => $user->can('delete', $payment),
                ];
            });
    }

    /**
     * The payment dialog serves both creating and editing payments.
     */
    protected function authorizePaymentDialog(?int $customerId): void
    {
        abort_unless(auth()->user()->can('Create:OrderPayment') || auth()->user()->can('Update:OrderPayment'), 403);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function authorizePaymentSave(?OrderPayment $payment, array $data): void
    {
        $this->authorize($payment ? 'update' : 'create', $payment ?? OrderPayment::class);
    }

    /**
     * A payment made for an order, a customer payment that the FIFO allocation spent on old debts,
     * or a customer payment that is still unallocated (a prepayment).
     */
    private function kind(OrderPayment $payment): string
    {
        if ($payment->order_id !== null) {
            return self::KIND_ORDER;
        }

        return $payment->allocations_count > 0 ? self::KIND_DEBT : self::KIND_PREPAYMENT;
    }
}
