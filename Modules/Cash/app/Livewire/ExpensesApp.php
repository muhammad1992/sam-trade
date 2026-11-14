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
use Modules\Cash\Models\Expense;
use Modules\Cash\Models\ExpenseCategory;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ExpensesApp extends Component implements HasMingles
{
    use InteractsWithMingles;
    use ProvidesCashFilters;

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
     * Expenses of the period; `$trashed` lists the deleted ones instead (the recycle bin).
     *
     * @return list<array<string, mixed>>
     */
    public function loadRows(string $dateFrom, string $dateTo, bool $trashed = false): array
    {
        Gate::authorize('viewAny', Expense::class);
        [$from, $to] = $this->validatedPeriod($dateFrom, $dateTo);

        return $this->rows(fn (Builder $query) => $query->whereBetween('date', [$from, $to]), $trashed)->all();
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
     * @param  list<int>  $ids
     */
    public function exportExpenses(array $ids, bool $trashed = false): BinaryFileResponse
    {
        Gate::authorize('viewAny', Expense::class);
        Validator::make(['ids' => $ids], [
            'ids' => ['array'],
            'ids.*' => ['integer', 'distinct'],
        ])->validate();

        $rows = $this->rows(fn (Builder $query) => $query->whereKey($ids), $trashed)->keyBy('id');
        $exportRows = collect($ids)
            ->map(fn (int $id): ?array => $rows->get($id))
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
                'id' => $expense->id,
                'number' => static::documentNumber('РК', $expense->id),
                'date' => $expense->date->toDateString(),
                'category_id' => $expense->category_id,
                'category_name' => $expense->category?->name,
                'cashbox_id' => $expense->cashbox_id,
                'cashbox_name' => $expense->cashbox?->name,
                'currency_id' => $expense->currency_id,
                'currency' => $expense->currency?->name,
                'amount' => (float) $expense->amount,
                'note' => $expense->note,
                'attachments_count' => (int) $expense->attachments_count,
                'trashed' => $trashed,
                'can_update' => ! $trashed && $user->can('update', $expense),
                'can_delete' => ! $trashed && $user->can('delete', $expense),
                'can_restore' => $trashed && $user->can('restore', $expense),
                'can_force_delete' => $trashed && $user->can('forceDelete', $expense),
            ]);
    }
}
