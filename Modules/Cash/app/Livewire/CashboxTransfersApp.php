<?php

namespace Modules\Cash\Livewire;

use Ijpatricio\Mingle\Concerns\InteractsWithMingles;
use Ijpatricio\Mingle\Contracts\HasMingles;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Livewire\Component;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Cash\Actions\CalculateCashboxBalanceFromDate;
use Modules\Cash\Export\CashboxTransfersExport;
use Modules\Cash\Filament\Resources\CashboxTransferResource;
use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\CashboxTransfer;
use Modules\Cash\Models\Currency;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CashboxTransfersApp extends Component implements HasMingles
{
    use InteractsWithMingles;

    public function component(): string
    {
        return 'Modules/Cash/resources/js/CashboxTransfersApp/index.js';
    }

    public function mingleData(): array
    {
        Gate::authorize('viewAny', CashboxTransfer::class);

        return [
            'cashboxes' => Cashbox::query()->orderBy('sort_order')->orderBy('name')->get()->map(fn (Cashbox $cashbox): array => [
                'id' => $cashbox->id,
                'name' => $cashbox->name,
                'active' => $cashbox->status === Cashbox::STATUS_ACTIVE,
            ])->all(),
            'currencies' => Currency::query()->orderBy('id')->get(['id', 'name', 'code'])->toArray(),
            'today' => today()->toDateString(),
            'canCreate' => Gate::allows('create', CashboxTransfer::class),
        ];
    }

    /**
     * Transfers dated within the period, newest first; deleted ones are included for users who can restore them.
     *
     * @return list<array<string, mixed>>
     */
    public function loadTransfers(string $dateFrom, string $dateTo): array
    {
        Gate::authorize('viewAny', CashboxTransfer::class);
        Validator::make(compact('dateFrom', 'dateTo'), [
            'dateFrom' => ['required', 'date_format:Y-m-d'],
            'dateTo' => ['required', 'date_format:Y-m-d', 'after_or_equal:dateFrom'],
        ])->validate();

        return CashboxTransfer::query()
            ->when(Gate::allows('restoreAny', CashboxTransfer::class), fn ($query) => $query->withTrashed())
            ->with(['fromCashbox:id,name', 'toCashbox:id,name', 'currency:id,name,code'])
            ->whereBetween('date', [$dateFrom, $dateTo])
            ->orderByDesc('date')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (CashboxTransfer $transfer): array => $this->transferRow($transfer))
            ->all();
    }

    public function cashboxBalance(?int $cashboxId, ?string $date): ?string
    {
        Gate::authorize('viewAny', CashboxTransfer::class);

        return CashboxTransferResource::cashboxBalanceLabel($cashboxId, $date);
    }

    /**
     * Creates a transfer, or updates the one whose id is given.
     *
     * @param  array<string, mixed>  $data
     * @return array{success: bool, message: string, errors?: array<string, list<string>>}
     */
    public function saveTransfer(array $data): array
    {
        $transfer = filled($data['id'] ?? null) ? CashboxTransfer::query()->findOrFail($data['id']) : null;
        $this->authorize($transfer ? 'update' : 'create', $transfer ?? CashboxTransfer::class);

        $validator = Validator::make($data, [
            'date' => ['required', 'date_format:Y-m-d'],
            'from_cashbox_id' => ['required', 'integer', 'exists:cashboxes,id'],
            'to_cashbox_id' => ['required', 'integer', 'exists:cashboxes,id', 'different:from_cashbox_id'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999999999999'],
            'currency_id' => ['required', 'integer', 'exists:currencies,id'],
            'note' => ['nullable', 'string', 'max:1000'],
        ], [
            'date.required' => 'Укажите дату перевода.',
            'date.date_format' => 'Укажите корректную дату перевода.',
            'from_cashbox_id.required' => 'Выберите кассу, из которой переводятся деньги.',
            'from_cashbox_id.exists' => 'Касса отправителя не найдена.',
            'to_cashbox_id.required' => 'Выберите кассу, в которую переводятся деньги.',
            'to_cashbox_id.exists' => 'Касса получателя не найдена.',
            'to_cashbox_id.different' => 'Касса отправителя и касса получателя должны отличаться.',
            'amount.required' => 'Укажите сумму перевода.',
            'amount.numeric' => 'Сумма должна быть числом.',
            'amount.gt' => 'Сумма должна быть больше нуля.',
            'amount.max' => 'Сумма слишком большая.',
            'currency_id.required' => 'Выберите валюту.',
            'currency_id.exists' => 'Валюта не найдена.',
            'note.max' => 'Примечание не должно быть длиннее 1000 символов.',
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

        if ($transfer) {
            $transfer->update($attributes);

            return ['success' => true, 'message' => 'Перевод '.$this->transferNumber($transfer).' обновлён'];
        }

        $transfer = CashboxTransfer::query()->create($attributes);

        return ['success' => true, 'message' => 'Перевод '.$this->transferNumber($transfer).' создан'];
    }

    /**
     * Soft-deletes the transfers and recalculates the cashbox balances once from the earliest date.
     *
     * @param  list<int>  $ids
     * @return array{success: bool, message: string}
     */
    public function deleteTransfers(array $ids): array
    {
        $transfers = $this->findTransfers($ids);
        $transfers->each(fn (CashboxTransfer $transfer) => $this->authorize('delete', $transfer));

        DB::transaction(function () use ($transfers): void {
            CashboxTransfer::withoutEvents(fn () => $transfers->each(fn (CashboxTransfer $transfer) => $transfer->delete()));
            CalculateCashboxBalanceFromDate::run($transfers->min('date')->toDateString());
        });

        return ['success' => true, 'message' => 'Удалено переводов: '.$transfers->count()];
    }

    /**
     * @return array{success: bool, message: string}
     */
    public function restoreTransfer(int $id): array
    {
        $transfer = CashboxTransfer::onlyTrashed()->findOrFail($id);
        $this->authorize('restore', $transfer);

        $transfer->restore();

        return ['success' => true, 'message' => 'Перевод '.$this->transferNumber($transfer).' восстановлен'];
    }

    /**
     * @param  list<int>  $ids  transfer ids in the order they are shown
     */
    public function exportTransfers(array $ids): BinaryFileResponse
    {
        Gate::authorize('viewAny', CashboxTransfer::class);
        Validator::make(['ids' => $ids], ['ids' => ['array'], 'ids.*' => ['integer', 'distinct']])->validate();

        $transfers = CashboxTransfer::query()
            ->with(['fromCashbox:id,name', 'toCashbox:id,name', 'currency:id,name'])
            ->whereKey($ids)
            ->get()
            ->sortBy(fn (CashboxTransfer $transfer): int|false => array_search($transfer->id, $ids, true));

        $rows = $transfers->map(fn (CashboxTransfer $transfer): array => [
            $this->transferNumber($transfer),
            $transfer->date->format('d.m.Y'),
            (string) $transfer->fromCashbox?->name,
            (string) $transfer->toCashbox?->name,
            (float) $transfer->amount,
            (string) $transfer->currency?->name,
            (string) $transfer->note,
        ])->values()->all();

        return Excel::download(new CashboxTransfersExport($rows), 'cashbox-transfers-'.today()->format('Y-m-d').'.xlsx');
    }

    /**
     * @param  list<int>  $ids
     * @return Collection<int, CashboxTransfer>
     */
    private function findTransfers(array $ids): Collection
    {
        Validator::make(['ids' => $ids], [
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'distinct'],
        ])->validate();

        $transfers = CashboxTransfer::query()->whereKey($ids)->get();
        abort_if($transfers->count() !== count($ids), 404);

        return $transfers;
    }

    private function transferNumber(CashboxTransfer $transfer): string
    {
        return 'ПК-'.str_pad((string) $transfer->id, 4, '0', STR_PAD_LEFT);
    }

    /**
     * @return array<string, mixed>
     */
    private function transferRow(CashboxTransfer $transfer): array
    {
        return [
            'id' => $transfer->id,
            'number' => $this->transferNumber($transfer),
            'date' => $transfer->date->toDateString(),
            'time' => $transfer->created_at?->format('H:i'),
            'from_cashbox_id' => $transfer->from_cashbox_id,
            'from_cashbox' => $transfer->fromCashbox?->name,
            'to_cashbox_id' => $transfer->to_cashbox_id,
            'to_cashbox' => $transfer->toCashbox?->name,
            'amount' => (float) $transfer->amount,
            'currency_id' => $transfer->currency_id,
            'currency' => $transfer->currency?->name,
            'note' => $transfer->note,
            'deleted' => $transfer->trashed(),
            'can_update' => ! $transfer->trashed() && Gate::allows('update', $transfer),
            'can_delete' => ! $transfer->trashed() && Gate::allows('delete', $transfer),
            'can_restore' => $transfer->trashed() && Gate::allows('restore', $transfer),
        ];
    }
}
