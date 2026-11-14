<?php

namespace Modules\Cash\Livewire;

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
use Modules\Cash\Filament\Resources\CashboxTransferResource;
use Modules\Cash\Filament\Resources\CurrencyExchangeResource;
use Modules\Cash\Filament\Resources\IncomeResource;
use Modules\Cash\Livewire\Concerns\ProvidesCashFilters;
use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\CashboxTransfer;
use Modules\Cash\Models\CurrencyExchange;
use Modules\Cash\Models\Income;
use Modules\Repair\Models\RepairPayment;
use Modules\Trade\Filament\Resources\OrderResource\OrderResource;
use Modules\Trade\Filament\Resources\Payments\PaymentResource;
use Modules\Trade\Models\OrderPayment;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Every inflow of the cashboxes: manual incomes, customer payments, repair payments,
 * transfers from other cashboxes and currency exchanges (same sources as {@see Cashbox::incomesQuery()}).
 */
class IncomesApp extends Component implements HasMingles
{
    use InteractsWithMingles;
    use ProvidesCashFilters;

    public const SOURCE_INCOMES = 'incomes';

    public const SOURCE_ORDER_PAYMENTS = 'order_payments';

    public const SOURCE_REPAIR_PAYMENTS = 'repair_payments';

    public const SOURCE_CASHBOX_TRANSFERS = 'cashbox_transfers';

    public const SOURCE_CURRENCY_EXCHANGES = 'currency_exchanges';

    public const SOURCES = [
        self::SOURCE_INCOMES,
        self::SOURCE_ORDER_PAYMENTS,
        self::SOURCE_REPAIR_PAYMENTS,
        self::SOURCE_CASHBOX_TRANSFERS,
        self::SOURCE_CURRENCY_EXCHANGES,
    ];

    public function component(): string
    {
        return 'Modules/Cash/resources/js/IncomesApp/index.js';
    }

    public function mingleData(): array
    {
        Gate::authorize('viewAny', Income::class);

        return [
            ...$this->cashFilterOptions(),
            'today' => today()->toDateString(),
            'can' => [
                'create' => IncomeResource::canCreate(),
                'delete_any' => auth()->user()->can('Delete:Income'),
            ],
        ];
    }

    /**
     * Inflows of the period plus a compact copy of the equally long period before it (for trends).
     * `$trashed` lists the deleted manual incomes instead (the recycle bin).
     *
     * @return array{rows: list<array<string, mixed>>, previous: list<array{type: string, cashbox_id: ?int, currency_id: ?int, amount: float}>}
     */
    public function loadRows(string $dateFrom, string $dateTo, bool $trashed = false): array
    {
        Gate::authorize('viewAny', Income::class);
        [$from, $to] = $this->validatedPeriod($dateFrom, $dateTo);

        if ($trashed) {
            return ['rows' => $this->incomeRows(fn (Builder $query) => $query->onlyTrashed()->whereBetween('date', [$from, $to]))->values()->all(), 'previous' => []];
        }

        return [
            'rows' => $this->periodRows($from, $to)->all(),
            'previous' => $this->periodRows(...static::previousPeriod($from, $to))
                ->map(fn (array $row): array => [
                    'type' => $row['type'],
                    'cashbox_id' => $row['cashbox_id'],
                    'currency_id' => $row['currency_id'],
                    'amount' => $row['amount'],
                ])
                ->all(),
        ];
    }

    /**
     * @param  list<string>  $keys  `{source}-{id}` keys of the rows in the order shown
     */
    public function exportIncomes(array $keys, bool $trashed = false): BinaryFileResponse
    {
        Gate::authorize('viewAny', Income::class);
        Validator::make(['keys' => $keys], [
            'keys' => ['array'],
            'keys.*' => ['string', 'distinct', 'regex:/^('.implode('|', self::SOURCES).')-\d+$/'],
        ])->validate();

        $idsBySource = collect($keys)
            ->map(fn (string $key): array => explode('-', $key, 2))
            ->groupBy(0)
            ->map(fn (Collection $pairs): array => $pairs->pluck(1)->map(fn (string $id): int => (int) $id)->all());
        $rows = $this->sourceRows(
            fn (string $source, Builder $query) => $idsBySource->has($source)
                ? $query->when($trashed && $source === self::SOURCE_INCOMES, fn (Builder $query) => $query->onlyTrashed())->whereKey($idsBySource[$source])
                : $query->whereRaw('1 = 0'),
        )->keyBy('key');

        $exportRows = collect($keys)
            ->map(fn (string $key): ?array => $rows->get($key))
            ->filter()
            ->values()
            ->map(fn (array $row, int $index): array => [
                $index + 1,
                $row['number'],
                Carbon::parse($row['date'])->format('d.m.Y'),
                $row['time'],
                $row['cashbox_name'],
                $row['type_label'],
                $row['note'],
                $row['amount'],
                $row['currency'],
            ])
            ->all();

        return Excel::download(
            new TableExport(['№', 'Документ', 'Дата', 'Время', 'Касса', 'Категория', 'Описание', 'Сумма', 'Валюта'], $exportRows),
            'prixod-kassa-'.today()->format('Y-m-d').'.xlsx',
        );
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function periodRows(string $from, string $to): Collection
    {
        return $this->sourceRows(fn (string $source, Builder $query) => $query->whereBetween('date', [$from, $to]));
    }

    /**
     * @param  Closure(string, Builder): mixed  $constrain  narrows the query of every source
     * @return Collection<int, array<string, mixed>>
     */
    private function sourceRows(Closure $constrain): Collection
    {
        return collect()
            ->concat($this->incomeRows(fn (Builder $query) => $constrain(self::SOURCE_INCOMES, $query)))
            ->concat($this->orderPaymentRows(fn (Builder $query) => $constrain(self::SOURCE_ORDER_PAYMENTS, $query)))
            ->concat($this->repairPaymentRows(fn (Builder $query) => $constrain(self::SOURCE_REPAIR_PAYMENTS, $query)))
            ->concat($this->transferRows(fn (Builder $query) => $constrain(self::SOURCE_CASHBOX_TRANSFERS, $query)))
            ->concat($this->exchangeRows(fn (Builder $query) => $constrain(self::SOURCE_CURRENCY_EXCHANGES, $query)))
            ->sortBy([['date', 'desc'], ['created_at', 'desc'], ['key', 'asc']])
            ->values();
    }

    /**
     * @param  Closure(Builder): mixed  $constrain
     * @return Collection<int, array<string, mixed>>
     */
    private function incomeRows(Closure $constrain): Collection
    {
        $user = auth()->user();

        return Income::query()
            ->with(['cashbox:id,name', 'currency:id,name'])
            ->tap($constrain)
            ->get()
            ->map(function (Income $income) use ($user): array {
                $trashed = $income->trashed();

                return [
                    ...$this->row(self::SOURCE_INCOMES, $income->id, 'ПК', 'other', $income->date, $income->created_at),
                    'cashbox_id' => $income->cashbox_id,
                    'cashbox_name' => $income->cashbox?->name,
                    'currency_id' => $income->currency_id,
                    'currency' => $income->currency?->name,
                    'amount' => (float) $income->amount,
                    'note' => $income->note,
                    'url' => null,
                    'trashed' => $trashed,
                    'can_update' => ! $trashed && $user->can('update', $income),
                    'can_delete' => ! $trashed && $user->can('delete', $income),
                    'can_restore' => $trashed && $user->can('restore', $income),
                    'can_force_delete' => $trashed && $user->can('forceDelete', $income),
                ];
            });
    }

    /**
     * Payments taken with an order are sales; payments without one are customers paying off their debt.
     *
     * @param  Closure(Builder): mixed  $constrain
     * @return Collection<int, array<string, mixed>>
     */
    private function orderPaymentRows(Closure $constrain): Collection
    {
        $orderUrls = [];

        return OrderPayment::query()
            ->with(['order:id', 'customer:id,name', 'cashbox:id,name', 'currency:id,name'])
            ->tap($constrain)
            ->get()
            ->map(function (OrderPayment $payment) use (&$orderUrls): array {
                $order = $payment->order;
                if ($order !== null) {
                    $orderUrls[$order->id] ??= OrderResource::canView($order) ? OrderResource::getUrl('view', ['record' => $order]) : false;
                }
                $description = array_filter([
                    $order !== null ? 'Заказ '.static::documentNumber('ЗК', $order->id) : null,
                    $payment->customer?->name,
                    $payment->note,
                ]);

                return [
                    ...$this->row(self::SOURCE_ORDER_PAYMENTS, $payment->id, 'ОП', $order !== null ? 'sale' : 'client_payment', $payment->date, $payment->created_at),
                    ...$this->money($payment->cashbox_id, $payment->cashbox?->name, $payment->currency_id, $payment->currency?->name, $payment->amount),
                    'note' => implode(' · ', $description) ?: null,
                    'url' => $order !== null
                        ? ($orderUrls[$order->id] ?: null)
                        : (PaymentResource::canView($payment) ? PaymentResource::getUrl('view', ['record' => $payment]) : null),
                ];
            });
    }

    /**
     * @param  Closure(Builder): mixed  $constrain
     * @return Collection<int, array<string, mixed>>
     */
    private function repairPaymentRows(Closure $constrain): Collection
    {
        return RepairPayment::query()
            ->with(['cashbox:id,name', 'currency:id,name'])
            ->tap($constrain)
            ->get()
            ->map(fn (RepairPayment $payment): array => [
                ...$this->row(self::SOURCE_REPAIR_PAYMENTS, $payment->id, 'РП', 'repair', $payment->date, $payment->created_at),
                ...$this->money($payment->cashbox_id, $payment->cashbox?->name, $payment->currency_id, $payment->currency?->name, $payment->amount),
                'note' => 'Ремонт №'.$payment->repair_id.($payment->for_diagnostics ? ' (диагностика)' : ''),
                'url' => null,
            ]);
    }

    /**
     * @param  Closure(Builder): mixed  $constrain
     * @return Collection<int, array<string, mixed>>
     */
    private function transferRows(Closure $constrain): Collection
    {
        return CashboxTransfer::query()
            ->with(['fromCashbox:id,name', 'toCashbox:id,name', 'currency:id,name'])
            ->tap($constrain)
            ->get()
            ->map(fn (CashboxTransfer $transfer): array => [
                ...$this->row(self::SOURCE_CASHBOX_TRANSFERS, $transfer->id, 'ПВ', 'transfer', $transfer->date, $transfer->created_at),
                ...$this->money($transfer->to_cashbox_id, $transfer->toCashbox?->name, $transfer->currency_id, $transfer->currency?->name, $transfer->amount),
                'note' => implode(' · ', array_filter(['Из кассы «'.$transfer->fromCashbox?->name.'»', $transfer->note])),
                'url' => CashboxTransferResource::canEdit($transfer) ? CashboxTransferResource::getUrl('edit', ['record' => $transfer]) : null,
            ]);
    }

    /**
     * @param  Closure(Builder): mixed  $constrain
     * @return Collection<int, array<string, mixed>>
     */
    private function exchangeRows(Closure $constrain): Collection
    {
        return CurrencyExchange::query()
            ->with(['cashbox:id,name', 'fromCurrency:id,name', 'toCurrency:id,name'])
            ->tap($constrain)
            ->get()
            ->map(fn (CurrencyExchange $exchange): array => [
                ...$this->row(self::SOURCE_CURRENCY_EXCHANGES, $exchange->id, 'ОВ', 'exchange', $exchange->date, $exchange->created_at),
                ...$this->money($exchange->cashbox_id, $exchange->cashbox?->name, $exchange->to_currency_id, $exchange->toCurrency?->name, $exchange->to_amount),
                'note' => implode(' · ', array_filter([
                    'Обмен '.rtrim(rtrim(number_format((float) $exchange->from_amount, 2, '.', ' '), '0'), '.').' '.$exchange->fromCurrency?->name,
                    $exchange->note,
                ])),
                'url' => CurrencyExchangeResource::canView($exchange) ? CurrencyExchangeResource::getUrl('view', ['record' => $exchange]) : null,
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function row(string $source, int $id, string $prefix, string $type, mixed $date, ?Carbon $createdAt): array
    {
        return [
            'key' => $source.'-'.$id,
            'source' => $source,
            'id' => $id,
            'number' => static::documentNumber($prefix, $id),
            'type' => $type,
            'type_label' => self::typeLabel($type),
            'date' => Carbon::parse($date)->toDateString(),
            'time' => $createdAt?->format('H:i'),
            'created_at' => $createdAt?->toIso8601String(),
            'trashed' => false,
            'can_update' => false,
            'can_delete' => false,
            'can_restore' => false,
            'can_force_delete' => false,
        ];
    }

    /**
     * @return array{cashbox_id: ?int, cashbox_name: ?string, currency_id: ?int, currency: ?string, amount: float}
     */
    private function money(?int $cashboxId, ?string $cashboxName, ?int $currencyId, ?string $currency, mixed $amount): array
    {
        return [
            'cashbox_id' => $cashboxId,
            'cashbox_name' => $cashboxName,
            'currency_id' => $currencyId,
            'currency' => $currency,
            'amount' => (float) $amount,
        ];
    }

    private static function typeLabel(string $type): string
    {
        return match ($type) {
            'sale' => 'Продажи',
            'client_payment' => 'Оплата от клиентов',
            'repair' => 'Ремонт',
            'transfer' => 'Перевод между кассами',
            'exchange' => 'Обмен валют',
            default => 'Прочие',
        };
    }
}
