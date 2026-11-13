<?php

namespace Modules\Cash\Livewire;

use Ijpatricio\Mingle\Concerns\InteractsWithMingles;
use Ijpatricio\Mingle\Contracts\HasMingles;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use League\Flysystem\FilesystemException;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Modules\Cash\Actions\SyncExpenseAttachments;
use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\CashboxBalance;
use Modules\Cash\Models\CashboxCategory;
use Modules\Cash\Models\Currency;
use Modules\Cash\Models\Expense;
use Modules\Cash\Models\ExpenseCategory;
use Modules\Cash\Models\Income;
use Spatie\MediaLibrary\MediaCollections\Exceptions\FileCannotBeAdded;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class CashApp extends Component implements HasMingles
{
    use InteractsWithMingles, WithFileUploads;

    /**
     * Files uploaded from the Vue expense forms right before addExpense/updateExpense is called.
     *
     * @var array<int, TemporaryUploadedFile>
     */
    public array $attachments = [];

    public $cashbox_id = null;

    public int $cashbox_category_id = -1;

    public $year = null;

    public $month = null;

    public $date = null;

    public $date_from = null;

    public $date_to = null;

    public $balances = [];

    public function component(): string
    {
        return 'Modules/Cash/resources/js/CashApp/index.js';
    }

    public function mingleData(): array
    {
        $cashboxes = $this->cashboxesQuery()->get();
        $categories = ExpenseCategory::all();
        $currencies = Currency::all();

        // Bazadagi eng eski yilni topish (Income va Expense jadvallaridan)
        $oldestIncomeYear = Income::min(DB::raw('EXTRACT(YEAR FROM date)'));
        $oldestExpenseYear = Expense::min(DB::raw('EXTRACT(YEAR FROM date)'));
        $beginYear = min(array_filter([$oldestIncomeYear, $oldestExpenseYear, now()->year]));

        return [
            'cashboxes' => $cashboxes,
            'categories' => $categories,
            'currencies' => $currencies,
            'cashbox_id' => $this->cashbox_id,
            'cashbox_category_id' => $this->cashbox_category_id,
            'cashbox_categories' => CashboxCategory::query()->orderBy('name')->get(['id', 'name']),
            'begin_year' => (int) $beginYear,
            'current_year' => (int) now()->year,
            'attachment_rules' => [
                'max_files' => Expense::MAX_ATTACHMENTS,
                'max_size_kb' => Expense::MAX_ATTACHMENT_SIZE_KB,
                'mime_types' => Expense::ATTACHMENT_MIME_TYPES,
            ],
        ];
    }

    public function filterByYear($year)
    {
        $this->year = $year;
    }

    private function cashboxesQuery(): Builder
    {
        return Cashbox::query()
            ->active()
            ->when($this->cashbox_category_id > 0, fn (Builder $query): Builder => $query->where('category_id', $this->cashbox_category_id));
    }

    public function getBalances()
    {
        return CashboxBalance::selectRaw(
            'cashbox_id,
             SUM(CASE WHEN currency_id = 1 THEN amount ELSE 0 END) AS sum_amount,
             SUM(CASE WHEN currency_id = 2 THEN amount ELSE 0 END) AS usd_amount'
        )
            ->whereIn('cashbox_id', $this->cashboxesQuery()->select('id'))
            ->when($this->cashbox_id != -1, function ($query) {
                return $query->where('cashbox_id', $this->cashbox_id);
            })
            // ->whereBetween('date', [$this->date_from, $this->date_to])
            ->groupBy('cashbox_id')
            ->orderBy('cashbox_id')
            ->get();
    }

    public function getSummaries(string $sortBy = 'balance_uzs'): array
    {
        $cashboxId = $this->cashbox_id > 0 ? $this->cashbox_id : null;

        $balancesBegin = $this->formatByCashboxAndCurrency(
            CashboxBalance::getBalancesByCashbox($this->date_from, $cashboxId, false)
        );

        $balancesEnd = $this->formatByCashboxAndCurrency(
            CashboxBalance::getBalancesByCashbox($this->date_to, $cashboxId)
        );

        $incomes = $this->formatByCashboxAndCurrency(
            $this->getIncomes($this->date_from, $this->date_to, $cashboxId)
        );

        $expenses = $this->formatByCashboxAndCurrency(
            $this->getExpenses($this->date_from, $this->date_to, $cashboxId)
        );

        $cashboxIds = array_unique(
            array_merge(array_keys($balancesBegin), array_keys($balancesEnd), array_keys($incomes), array_keys($expenses))
        );

        $table = [];

        $cashboxes = $this->cashboxesQuery()->whereIn('id', $cashboxIds)
            ->orderBy('id')
            ->select(['id', 'name', 'sort_order'])
            ->get()->toArray();

        foreach ($cashboxes as $cashbox) {
            $row = [
                'cashbox_id' => $cashbox['id'],
                'cashbox_name' => $cashbox['name'],
                'sort_order' => $cashbox['sort_order'],
            ];

            $row['balance_begin'] = $balancesBegin[$cashbox['id']] ?? [];
            $row['balance_end'] = $balancesEnd[$cashbox['id']] ?? [];
            $row['income'] = $incomes[$cashbox['id']] ?? [];
            $row['expense'] = $expenses[$cashbox['id']] ?? [];

            $table[] = $row;
        }

        $currencyId = $sortBy === 'balance_usd' ? Currency::USD_ID : Currency::UZS_ID;
        $sorting = match ($sortBy) {
            'name' => [],
            'sort_order' => [['sort_order', 'asc']],
            default => [fn (array $first, array $second): int => ($second['balance_end'][$currencyId] ?? 0) <=> ($first['balance_end'][$currencyId] ?? 0)],
        };

        return collect($table)->sortBy([
            ...$sorting,
            ['cashbox_name', 'asc'],
            ['cashbox_id', 'asc'],
        ])->values()->all();
    }

    public function getTotalExpenses()
    {
        $cashboxId = $this->cashbox_id > 0 ? $this->cashbox_id : null;

        $expenses = $this->getExpensesTotalByCategories($this->date_from, $this->date_to, $cashboxId);

        return $expenses->groupBy('category_id')
            ->map(function ($item) {
                $amounts = $item->pluck('amount', 'currency_id');
                foreach ($amounts as $currency_id => $amount) {
                    $res[$currency_id] = $amount;
                }

                return $res;
            })
            ->toArray();
    }

    private function getIncomes($date_from, $date_to, $cashboxId): Collection
    {
        $unionQuery = Cashbox::incomesQuery($date_from, $date_to, $cashboxId);

        $incomesQuery = DB::table(DB::raw("({$unionQuery->toRawSql()}) as sub"))
            ->whereIn('cashbox_id', $this->cashboxesQuery()->select('id'))
            ->select(['cashbox_id', 'currency_id'])
            ->selectRaw('SUM(amount) as amount')
            ->groupBy('cashbox_id', 'currency_id');

        return $incomesQuery->get();
    }

    private function getExpenses($date_from, $date_to, $cashboxId): Collection
    {
        $unionQuery = Cashbox::expensesQuery($date_from, $date_to, $cashboxId);

        $expensesQuery = DB::table(DB::raw("({$unionQuery->toRawSql()}) as sub"))
            ->whereIn('cashbox_id', $this->cashboxesQuery()->select('id'))
            ->select(['cashbox_id', 'currency_id'])
            ->selectRaw('SUM(amount) as amount')
            ->groupBy('cashbox_id', 'currency_id');

        return $expensesQuery->get();
    }

    private function getExpensesTotalByCategories($date_from, $date_to, $cashboxId): Collection
    {
        return Expense::query()
            ->whereIn('cashbox_id', $this->cashboxesQuery()->select('id'))
            ->when($cashboxId, fn (Builder $query): Builder => $query->where('cashbox_id', $cashboxId))
            ->whereBetween('date', [$date_from, $date_to])
            ->select(['category_id', 'currency_id'])
            ->selectRaw('SUM(amount) as amount')
            ->groupBy('category_id', 'currency_id')
            ->get();
    }

    private function formatByCashboxAndCurrency(Collection $items)
    {
        return $items->groupBy('cashbox_id')
            ->map(function ($item) {
                $amounts = $item->pluck('amount', 'currency_id');
                foreach ($amounts as $currency_id => $amount) {
                    $res[$currency_id] = $amount;
                }

                return $res;
            })
            ->toArray();
    }

    public function setFilters($year, $month, $date_from, $date_to)
    {
        $this->year = $year;
        $this->month = $month;
        $this->date_from = $date_from;
        $this->date_to = $date_to;

        $this->balances = $this->getBalances();

        return true;
    }

    public function loadIncomes()
    {
        $cashboxId = $this->cashbox_id > 0 ? $this->cashbox_id : null;

        $unionQuery = Cashbox::incomesQuery($this->date_from, $this->date_to, $cashboxId);

        $results = DB::table(DB::raw("({$unionQuery->toRawSql()}) as sub"))
            ->whereIn('cashbox_id', $this->cashboxesQuery()->select('id'))
            ->orderBy('date', 'desc')
            ->orderBy('created_at', 'desc')
            ->get();

        $currency_ids = $results
            ->unique('currency_id')
            ->pluck('currency_id')
            ->toArray();

        $currencies = Currency::whereIn('id', $currency_ids)
            ->get(['id', 'code', 'name'])
            ->keyBy('id')
            ->toArray();

        $cashboxes = Cashbox::query()
            ->get(['id', 'name'])
            ->keyBy('id')
            ->toArray();

        $incomes = $results->map(function ($row) use ($currencies, $cashboxes) {
            if ($row->currency_id) {
                $row->currency = $currencies[$row->currency_id];
            } else {
                $row->currency = null;
            }
            if ($row->cashbox_id) {
                $row->cashbox = $cashboxes[$row->cashbox_id];
            } else {
                $row->cashbox = null;
            }
            $row->amount = (float) $row->amount;

            return $row;
        });

        return [
            'incomes' => $incomes,
        ];
    }

    public function loadExpenses()
    {
        $cashboxId = $this->cashbox_id > 0 ? $this->cashbox_id : null;

        $unionQuery = Cashbox::expensesQuery($this->date_from, $this->date_to, $cashboxId);

        $results = DB::table(DB::raw("({$unionQuery->toRawSql()}) as sub"))
            ->whereIn('cashbox_id', $this->cashboxesQuery()->select('id'))
            ->orderBy('date', 'desc')
            ->orderBy('created_at', 'desc')
            ->get();

        $currency_ids = $results
            ->unique('currency_id')
            ->pluck('currency_id')
            ->toArray();

        $currencies = Currency::whereIn('id', $currency_ids)
            ->get(['id', 'code', 'name'])
            ->keyBy('id')
            ->toArray();

        $categories = ExpenseCategory::query()
            ->get(['id', 'name'])
            ->keyBy('id')
            ->toArray();

        $cashboxes = Cashbox::query()
            ->get(['id', 'name'])
            ->keyBy('id')
            ->toArray();

        $attachmentCounts = $this->countExpenseAttachments(
            $results->where('source', 'expenses')->pluck('id')->map(fn ($id): int => (int) $id)->all()
        );

        $expenses = $results->map(function ($row) use ($currencies, $categories, $cashboxes, $attachmentCounts) {
            if ($row->currency_id) {
                $row->currency = $currencies[$row->currency_id];
            } else {
                $row->currency = null;
            }
            if ($row->category_id) {
                $row->category = $categories[$row->category_id];
            } else {
                $row->category = null;
            }
            if ($row->cashbox_id) {
                $row->cashbox = $cashboxes[$row->cashbox_id];
            } else {
                $row->cashbox = null;
            }
            $row->amount = (float) $row->amount;
            $row->attachments_count = $row->source === 'expenses' ? ($attachmentCounts[(int) $row->id] ?? 0) : 0;

            return $row;
        });

        return [
            'expenses' => $expenses,
        ];
    }

    /**
     * @param  array<int, int>  $expenseIds
     * @return array<int, int> attachment count keyed by expense id
     */
    private function countExpenseAttachments(array $expenseIds): array
    {
        if ($expenseIds === []) {
            return [];
        }

        return Media::query()
            ->where('model_type', (new Expense)->getMorphClass())
            ->where('collection_name', Expense::ATTACHMENTS_COLLECTION)
            ->whereIn('model_id', $expenseIds)
            ->groupBy('model_id')
            ->selectRaw('model_id, count(*) as aggregate')
            ->pluck('aggregate', 'model_id')
            ->map(fn ($count): int => (int) $count)
            ->all();
    }

    /**
     * @return array<int, array{id: int, name: string, mime_type: ?string, size: int, url: string}>
     */
    public function getExpenseAttachments(int $expenseId): array
    {
        $expense = Expense::query()->findOrFail($expenseId);

        $this->authorize('view', $expense);

        return $expense->getMedia(Expense::ATTACHMENTS_COLLECTION)
            ->map(fn (Media $media): array => [
                'id' => $media->id,
                'name' => $media->file_name,
                'mime_type' => $media->mime_type,
                'size' => (int) $media->size,
                'url' => $media->getTemporaryUrl(now()->addMinutes(15)),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function attachmentRules(): array
    {
        return [
            'attachments' => ['array', 'max:'.Expense::MAX_ATTACHMENTS],
            'attachments.*' => [
                'file',
                'max:'.Expense::MAX_ATTACHMENT_SIZE_KB,
                'mimetypes:'.implode(',', Expense::ATTACHMENT_MIME_TYPES),
            ],
        ];
    }

    /**
     * @return array{errors: array<string, array<int, string>>}
     */
    private function attachmentStorageFailed(\Throwable $exception): array
    {
        report($exception);

        return ['errors' => ['attachments' => ['Не удалось сохранить файлы. Попробуйте ещё раз.']]];
    }

    public function addIncome($data)
    {
        $rules = [
            'amount' => 'required',
            'currency_id' => 'required',
            'cashbox_id' => 'required',
            'date' => 'required',
            'note' => 'nullable|string',
        ];

        $validator = Validator::make($data, $rules);

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors(),
            ], 422);
        }

        $validated = $validator->validated();

        Income::create($validated);

        return 'success';
    }

    public function updateIncome($data)
    {
        $rules = [
            'id' => 'required',
            'amount' => 'required',
            'currency_id' => 'required',
            'cashbox_id' => 'required',
            'date' => 'required',
            'note' => 'nullable|string',
        ];

        $validator = Validator::make($data, $rules);

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors(),
            ], 422);
        }

        $validated = $validator->validated();

        Income::find($data['id'])->update($validated);

        return 'success';
    }

    public function deleteIncome($id)
    {
        $model = Income::find($id);

        if ($model->exists()) {
            $model->delete();

            return 'success';
        } else {
            return 'not found';
        }
    }

    public function addExpense($data)
    {
        $rules = [
            'amount' => 'required',
            'currency_id' => 'required',
            'category_id' => 'required',
            'cashbox_id' => 'required',
            'date' => 'required',
            'note' => 'nullable|string',
            ...$this->attachmentRules(),
        ];

        try {
            $validator = Validator::make([...$data, 'attachments' => $this->attachments], $rules);

            if ($validator->fails()) {
                return ['errors' => $validator->errors()->toArray()];
            }

            $validated = $validator->validated();

            DB::transaction(function () use ($validated): void {
                $expense = Expense::create(Arr::except($validated, ['attachments']));

                SyncExpenseAttachments::run($expense, $this->attachments);
            });
        } catch (FileCannotBeAdded|FilesystemException $exception) {
            return $this->attachmentStorageFailed($exception);
        } finally {
            $this->reset('attachments');
        }

        return 'success';
    }

    public function updateExpense($data)
    {
        $rules = [
            'id' => 'required',
            'amount' => 'required',
            'currency_id' => 'required',
            'category_id' => 'required',
            'cashbox_id' => 'required',
            'date' => 'required',
            'note' => 'nullable|string',
            'removed_attachment_ids' => ['nullable', 'array'],
            'removed_attachment_ids.*' => ['integer'],
            ...$this->attachmentRules(),
        ];

        try {
            $validator = Validator::make([...$data, 'attachments' => $this->attachments], $rules);

            if ($validator->fails()) {
                return ['errors' => $validator->errors()->toArray()];
            }

            $validated = $validator->validated();

            $expense = Expense::query()->findOrFail($validated['id']);

            DB::transaction(function () use ($expense, $validated): void {
                $expense->update(Arr::except($validated, ['id', 'attachments', 'removed_attachment_ids']));

                SyncExpenseAttachments::run($expense, $this->attachments, $validated['removed_attachment_ids'] ?? []);
            });
        } catch (ValidationException $exception) {
            return ['errors' => $exception->errors()];
        } catch (FileCannotBeAdded|FilesystemException $exception) {
            return $this->attachmentStorageFailed($exception);
        } finally {
            $this->reset('attachments');
        }

        return 'success';
    }

    public function deleteExpense($id)
    {
        $model = Expense::find($id);

        if ($model->exists()) {
            $model->delete();

            return 'success';
        } else {
            return 'not found';
        }
    }
}
