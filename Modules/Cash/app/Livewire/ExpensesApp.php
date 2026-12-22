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
use Modules\Cash\Filament\Resources\ExpenseResource;
use Modules\Cash\Livewire\Concerns\ProvidesCashFilters;
use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\Expense;
use Modules\Cash\Models\ExpenseCategory;
use Modules\Trade\Filament\Resources\DeviceReturnResource\DeviceReturnResource;
use Modules\Trade\Models\DeviceReturnPayment;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Cash outflows: manual expenses plus money paid back to customers on device returns
 * (the same refunds {@see Cashbox::expensesQuery()} takes out of the cashbox).
 */
class ExpensesApp extends Component implements HasMingles
{
    use InteractsWithMingles;
    use ProvidesCashFilters;

    public const SOURCE_EXPENSES = 'expenses';

    public const SOURCE_DEVICE_RETURN_PAYMENTS = 'device_return_payments';

    public const DEVICE_RETURN_CATEGORY = 'Возврат покупателю';

    public function component(): string
    {
        return 'Modules/Cash/resources/js/ExpensesApp/index.js';
    }

    public function mingleData(): array
    {
        Gate::authorize('viewAny', Expense::class);

        return [
            ...$this->cashFilterOptions(),
            'categories' => ExpenseCategory::query()->orderBy('name')->get(['id', 'name'])->toArray(),
            'today' => today()->toDateString(),
            'can' => [
                'create' => ExpenseResource::canCreate(),
                'delete_any' => auth()->user()->can('Delete:Expense'),
            ],
        ];
    }

    /**
     * Expenses and device return refunds of the period; `$trashed` lists the deleted expenses instead (the recycle bin).
     *
     * @return list<array<string, mixed>>
     */
    public function loadRows(string $dateFrom, string $dateTo, bool $trashed = false): array
    {
        Gate::authorize('viewAny', Expense::class);
        [$from, $to] = $this->validatedPeriod($dateFrom, $dateTo);
        $inPeriod = fn (Builder $query) => $query->whereBetween('date', [$from, $to]);

        if ($trashed) {
            return $this->rows($inPeriod, true)->all();
        }

        return $this->rows($inPeriod, false)
            ->concat($this->deviceReturnPaymentRows($inPeriod))
            ->sortBy([['date', 'desc'], ['created_at', 'desc']])
            ->values()
            ->all();
    }

    /**
     * @return list<array{id: int, name: string, mime_type: ?string, size: int, url: string}>
     */
    public function expenseAttachments(int $expenseId): array
    {
        $expense = Expense::withTrashed()->findOrFail($expenseId);

        Gate::authorize('view', $expense);

        return $expense->attachmentLinks();
    }

    /**
     * @param  list<int|string>  $keys  row keys in the order shown: an expense id, or `device_return_payments-{id}` for a refund
     */
    public function exportExpenses(array $keys, bool $trashed = false): BinaryFileResponse
    {
        Gate::authorize('viewAny', Expense::class);
        Validator::make(['keys' => $keys], [
            'keys' => ['array'],
            'keys.*' => ['distinct', 'regex:/^(\d+|'.self::SOURCE_DEVICE_RETURN_PAYMENTS.'-\d+)$/'],
        ])->validate();

        $keys = array_map(fn (int|string $key): string => (string) $key, $keys);
        $expenseIds = array_map(intval(...), array_filter($keys, ctype_digit(...)));
        $refundIds = array_map(
            fn (string $key): int => (int) substr($key, strlen(self::SOURCE_DEVICE_RETURN_PAYMENTS) + 1),
            array_filter($keys, fn (string $key): bool => ! ctype_digit($key)),
        );

        $rows = $this->rows(fn (Builder $query) => $query->whereKey($expenseIds), $trashed)
            ->concat($trashed ? [] : $this->deviceReturnPaymentRows(fn (Builder $query) => $query->whereKey($refundIds)))
            ->keyBy('key');
        $exportRows = collect($keys)
            ->map(fn (string $key): ?array => $rows->get($key))
            ->filter()
            ->values()
            ->map(fn (array $row, int $index): array => [
                $index + 1,
                $row['number'],
                Carbon::parse($row['date'])->format('d.m.Y'),
                $row['category_name'],
                $row['note'],
                $row['cashbox_name'],
                $row['amount'],
                $row['currency'],
                $row['attachments_count'],
            ])
            ->all();

        return Excel::download(
            new TableExport(['№', 'Документ', 'Дата', 'Категория', 'Описание', 'Касса', 'Сумма', 'Валюта', 'Файлы'], $exportRows),
            'rasxod-kassa-'.today()->format('Y-m-d').'.xlsx',
        );
    }

    /**
     * @param  Closure(Builder<Expense>): mixed  $constrain
     * @return Collection<int, array<string, mixed>>
     */
    private function rows(Closure $constrain, bool $trashed): Collection
    {
        $user = auth()->user();

        return Expense::query()
            ->when($trashed, fn (Builder $query) => $query->onlyTrashed())
            ->with(['category:id,name', 'cashbox:id,name', 'currency:id,name'])
            ->withCount(['media as attachments_count' => fn (Builder $query) => $query->where('collection_name', Expense::ATTACHMENTS_COLLECTION)])
            ->tap($constrain)
            ->orderByDesc('date')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Expense $expense): array => [
                'key' => (string) $expense->id,
                'source' => self::SOURCE_EXPENSES,
                'id' => $expense->id,
                'number' => static::documentNumber('РК', $expense->id),
                'date' => $expense->date->toDateString(),
                'created_at' => $expense->created_at?->toIso8601String(),
                'category_id' => $expense->category_id,
                'category_name' => $expense->category?->name,
                'cashbox_id' => $expense->cashbox_id,
                'cashbox_name' => $expense->cashbox?->name,
                'currency_id' => $expense->currency_id,
                'currency' => $expense->currency?->name,
                'amount' => (float) $expense->amount,
                'note' => $expense->note,
                'attachments_count' => (int) $expense->attachments_count,
                'url' => null,
                'trashed' => $trashed,
                'can_update' => ! $trashed && $user->can('update', $expense),
                'can_delete' => ! $trashed && $user->can('delete', $expense),
                'can_restore' => $trashed && $user->can('restore', $expense),
                'can_force_delete' => $trashed && $user->can('forceDelete', $expense),
            ]);
    }

    /**
     * Money paid back to customers on device returns: read-only here, it is changed on the return itself.
     *
     * @param  Closure(Builder<DeviceReturnPayment>): mixed  $constrain
     * @return Collection<int, array<string, mixed>>
     */
    private function deviceReturnPaymentRows(Closure $constrain): Collection
    {
        $returnUrls = [];

        return DeviceReturnPayment::query()
            ->with(['deviceReturn:id,returner_name', 'cashbox:id,name', 'currency:id,name'])
            ->tap($constrain)
            ->orderByDesc('date')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->map(function (DeviceReturnPayment $payment) use (&$returnUrls): array {
                $deviceReturn = $payment->deviceReturn;
                if ($deviceReturn !== null) {
                    $returnUrls[$deviceReturn->id] ??= DeviceReturnResource::canView($deviceReturn)
                        ? DeviceReturnResource::getUrl('view', ['record' => $deviceReturn])
                        : false;
                }

                return [
                    'key' => self::SOURCE_DEVICE_RETURN_PAYMENTS.'-'.$payment->id,
                    'source' => self::SOURCE_DEVICE_RETURN_PAYMENTS,
                    'id' => $payment->id,
                    'number' => static::documentNumber('ВЗ', $payment->device_return_id),
                    'date' => $payment->date->toDateString(),
                    'created_at' => $payment->created_at?->toIso8601String(),
                    'category_id' => null,
                    'category_name' => self::DEVICE_RETURN_CATEGORY,
                    'cashbox_id' => $payment->cashbox_id,
                    'cashbox_name' => $payment->cashbox?->name,
                    'currency_id' => $payment->currency_id,
                    'currency' => $payment->currency?->name,
                    'amount' => (float) $payment->amount,
                    'note' => implode(' · ', array_filter([
                        $deviceReturn?->returner_name !== null ? 'Возврат от '.$deviceReturn->returner_name : null,
                        $payment->note,
                    ])) ?: null,
                    'attachments_count' => 0,
                    'url' => $deviceReturn !== null ? ($returnUrls[$deviceReturn->id] ?: null) : null,
                    'trashed' => false,
                    'can_update' => false,
                    'can_delete' => false,
                    'can_restore' => false,
                    'can_force_delete' => false,
                ];
            });
    }
}
