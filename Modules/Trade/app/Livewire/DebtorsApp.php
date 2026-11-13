<?php

namespace Modules\Trade\Livewire;

use Ijpatricio\Mingle\Concerns\InteractsWithMingles;
use Ijpatricio\Mingle\Contracts\HasMingles;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Livewire\Component;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Cash\Models\Currency;
use Modules\Trade\Export\DebtorsExport;
use Modules\Trade\Filament\Resources\CustomerResource\CustomerResource;
use Modules\Trade\Filament\Resources\DebtorResource\DebtorResource;
use Modules\Trade\Filament\Resources\OrderResource\OrderResource;
use Modules\Trade\Models\DebtLedger;
use Modules\Trade\Models\Order;
use Modules\Trade\Models\OrderPayment;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DebtorsApp extends Component implements HasMingles
{
    use InteractsWithMingles;

    public function component(): string
    {
        return 'Modules/Trade/resources/js/DebtorsApp/index.js';
    }

    public function mingleData(): array
    {
        Gate::authorize('viewAny', DebtLedger::class);

        $rows = $this->rows();
        $payments = OrderPayment::query()
            ->whereBetween('date', [now()->startOfMonth()->toDateString(), today()->toDateString()])
            ->selectRaw('currency_id, SUM(amount) as total')
            ->groupBy('currency_id')
            ->pluck('total', 'currency_id');

        return [
            'rows' => $rows->all(),
            'summary' => [
                'uzs' => $rows->sum('uzs_balance'),
                'usd' => $rows->sum('usd_balance'),
                'customers' => $rows->whereNotNull('customer_id')->count(),
                'orders' => $rows->whereNull('customer_id')->count(),
                'paid_uzs' => (float) ($payments[Currency::UZS_ID] ?? 0),
                'paid_usd' => (float) ($payments[Currency::USD_ID] ?? 0),
            ],
        ];
    }

    /**
     * @param  list<int>  $ids
     */
    public function exportDebtors(array $ids): BinaryFileResponse
    {
        Gate::authorize('viewAny', DebtLedger::class);
        Validator::make(['ids' => $ids], [
            'ids' => ['array'],
            'ids.*' => ['integer', 'distinct'],
        ])->validate();

        $rows = $this->rows()->whereIn('id', $ids)->values()->map(fn (array $row, int $index): array => [
            $index + 1,
            $row['name'],
            $row['uzs_balance'],
            $row['usd_balance'],
            $row['last_payment_date'],
            $row['debt_date'],
        ])->all();

        return Excel::download(new DebtorsExport($rows), 'debtors-'.today()->format('Y-m-d').'.xlsx');
    }

    private function rows(): Collection
    {
        $records = DebtorResource::debtorsQuery()
            ->with(['customer' => fn (BelongsTo $query) => $query
                ->withMax('payments', 'date')
                ->withMin(['debtLedgers' => fn (Builder $query) => $query->where('type', 'debit')->where('amount', '>', 0)], 'date')])
            ->orderByDesc('uzs_balance')
            ->orderByDesc('usd_balance')
            ->get();

        $orders = Order::query()
            ->whereIn('id', $records->pluck('order_id')->filter())
            ->withMax('payments', 'date')
            ->get()->keyBy('id');

        return $records->map(function (DebtLedger $record) use ($orders): array {
            $customer = $record->customer;
            $order = $orders->get($record->order_id);
            $canViewCustomer = $customer && CustomerResource::canView($customer);
            $canViewOrder = $order && OrderResource::canView($order);
            $url = $canViewCustomer
                ? CustomerResource::getUrl('view', ['record' => $customer->id])
                : ($canViewOrder ? OrderResource::getUrl('view', ['record' => $order->id]) : null);

            return [
                'id' => (int) $record->id,
                'customer_id' => $record->customer_id,
                'name' => $customer?->name ?? (filled($record->note) ? $record->note : 'Заказ №'.$record->order_id),
                'uzs_balance' => max(0, (float) $record->uzs_balance),
                'usd_balance' => max(0, (float) $record->usd_balance),
                'last_payment_date' => $customer?->payments_max_date ?? $order?->payments_max_date,
                'debt_date' => $customer?->debt_ledgers_min_date ?? $order?->date?->toDateString(),
                'url' => $url,
                'payment_url' => $canViewCustomer ? CustomerResource::getUrl('view', ['record' => $customer->id, 'action' => 'add_payment']) : null,
            ];
        });
    }
}
