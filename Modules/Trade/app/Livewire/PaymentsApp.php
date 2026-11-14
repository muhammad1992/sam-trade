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
use Illuminate\Validation\Rule;
use Livewire\Component;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\CashboxCategory;
use Modules\Cash\Services\CurrencyRateService;
use Modules\Inventory\Export\InventoryTableExport;
use Modules\Inventory\Livewire\Concerns\ProvidesInventoryFilters;
use Modules\Trade\Filament\Resources\CustomerResource\CustomerResource;
use Modules\Trade\Filament\Resources\OrderResource\OrderResource;
use Modules\Trade\Filament\Resources\Payments\PaymentResource;
use Modules\Trade\Models\Customer;
use Modules\Trade\Models\Order;
use Modules\Trade\Models\OrderPayment;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PaymentsApp extends Component implements HasMingles
{
    use InteractsWithMingles;
    use ProvidesInventoryFilters;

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
            'customers' => Customer::query()->orderBy('name')->get(['id', 'name'])->toArray(),
            'cashboxes' => Cashbox::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'category_id'])->toArray(),
            'cashbox_categories' => CashboxCategory::query()->orderBy('id')->get(['id', 'name'])->toArray(),
            'today' => today()->toDateString(),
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
        $days = Carbon::parse($from)->diffInDays(Carbon::parse($to)) + 1;

        return [
            'rows' => $this->rows(fn (Builder $query): Builder => $query->whereBetween('date', [$from, $to]))->all(),
            'previous_count' => OrderPayment::query()
                ->whereBetween('date', [Carbon::parse($from)->subDays($days)->toDateString(), Carbon::parse($from)->subDay()->toDateString()])
                ->count(),
        ];
    }

    /**
     * Orders of the customer that a new payment can be linked to, newest first, with their open debt.
     *
     * @return list<array{id: int, label: string, debt: float, currency_id: int, currency: ?string}>
     */
    public function customerOrders(int $customerId): array
    {
        $this->authorizeDialog();

        return Order::query()
            ->where('customer_id', $customerId)
            ->with('currency:id,name')
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->get(['id', 'date', 'remaining_amount', 'currency_id'])
            ->map(fn (Order $order): array => [
                'id' => $order->id,
                'label' => 'Заказ #'.$order->id.' ('.$order->date->format('d.m.Y').')',
                'debt' => (float) $order->remaining_amount,
                'currency_id' => $order->currency_id,
                'currency' => $order->currency?->name,
            ])
            ->all();
    }

    public function usdRate(string $date): ?float
    {
        $this->authorizeDialog();

        return app(CurrencyRateService::class)->usdRate($date);
    }

    /**
     * Creates a payment from the dialog, or updates the one whose id is given; the payment observers
     * allocate it and update the ledger and cashbox balances.
     *
     * @param  array<string, mixed>  $data
     * @return array{success: bool, message: string, errors?: array<string, list<string>>}
     */
    public function savePayment(array $data): array
    {
        $payment = filled($data['id'] ?? null) ? OrderPayment::query()->findOrFail($data['id']) : null;
        $this->authorize($payment ? 'update' : 'create', $payment ?? OrderPayment::class);

        $validator = Validator::make($data, [
            'customer_id' => ['required', 'integer', 'exists:customers,id'],
            'order_id' => ['nullable', 'integer', Rule::exists('orders', 'id')->where('customer_id', $data['customer_id'] ?? null)->whereNull('deleted_at')],
            'date' => ['required', 'date_format:Y-m-d'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999999'],
            'currency_id' => ['required', 'integer', 'exists:currencies,id'],
            'cashbox_id' => ['required', 'integer', 'exists:cashboxes,id'],
            'exchange_rate' => ['nullable', 'numeric', 'gt:0'],
            'note' => ['nullable', 'string', 'max:2000'],
        ], [
            'customer_id.required' => 'Выберите клиента.',
            'customer_id.exists' => 'Клиент не найден.',
            'order_id.exists' => 'Заказ не найден у выбранного клиента.',
            'date.required' => 'Укажите дату платежа.',
            'date.date_format' => 'Укажите корректную дату платежа.',
            'amount.required' => 'Укажите сумму платежа.',
            'amount.numeric' => 'Сумма должна быть числом.',
            'amount.gt' => 'Сумма должна быть больше нуля.',
            'amount.max' => 'Сумма слишком большая.',
            'currency_id.required' => 'Выберите валюту.',
            'currency_id.exists' => 'Валюта не найдена.',
            'cashbox_id.required' => 'Выберите кассу.',
            'cashbox_id.exists' => 'Касса не найдена.',
            'exchange_rate.gt' => 'Курс должен быть больше нуля.',
            'note.max' => 'Описание не должно быть длиннее 2000 символов.',
        ]);

        if ($validator->fails()) {
            return [
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors()->toArray(),
            ];
        }

        $attributes = $validator->validated();
        $attributes['note'] = filled($attributes['note'] ?? null) ? trim($attributes['note']) : null;

        if ($payment) {
            $payment->update($attributes);

            return ['success' => true, 'message' => 'Платеж №'.$payment->id.' обновлён'];
        }

        $payment = OrderPayment::query()->create($attributes);

        return ['success' => true, 'message' => 'Платеж №'.$payment->id.' создан'];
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
            new InventoryTableExport(['№', 'Платёж', 'Дата', 'Клиент', 'Заказ', 'Сумма', 'Валюта', 'Касса', 'Описание'], $exportRows),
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
    private function authorizeDialog(): void
    {
        abort_unless(auth()->user()->can('Create:OrderPayment') || auth()->user()->can('Update:OrderPayment'), 403);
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
