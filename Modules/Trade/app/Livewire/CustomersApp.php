<?php

namespace Modules\Trade\Livewire;

use App\Export\TableExport;
use Ijpatricio\Mingle\Concerns\InteractsWithMingles;
use Ijpatricio\Mingle\Contracts\HasMingles;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Livewire\Component;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Cash\Models\Currency;
use Modules\Trade\Filament\Resources\CustomerResource\CustomerResource;
use Modules\Trade\Filament\Resources\DebtorResource\DebtorResource;
use Modules\Trade\Livewire\Concerns\SavesPaymentsFromDialog;
use Modules\Trade\Models\Customer;
use Modules\Trade\Models\DebtLedger;
use Modules\Trade\Models\OrderPayment;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CustomersApp extends Component implements HasMingles
{
    use InteractsWithMingles;
    use SavesPaymentsFromDialog;

    public function component(): string
    {
        return 'Modules/Trade/resources/js/CustomersApp/index.js';
    }

    public function mingleData(): array
    {
        Gate::authorize('viewAny', Customer::class);

        $user = auth()->user();

        return [
            ...$this->paymentDialogOptions(),
            'rows' => $this->rows()->all(),
            'currencies' => Currency::query()->orderBy('id')->get(['id', 'name'])->toArray(),
            'base_currency_id' => Currency::UZS_ID,
            'month_start' => today()->startOfMonth()->toDateString(),
            'can' => [
                'create' => CustomerResource::canCreate(),
                'delete_any' => $user->can('Delete:Customer'),
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function loadRows(): array
    {
        Gate::authorize('viewAny', Customer::class);

        return $this->rows()->all();
    }

    /**
     * Creates a customer from the dialog, or updates the one whose id is given.
     *
     * @param  array<string, mixed>  $data
     * @return array{success: bool, message: string, errors?: array<string, list<string>>}
     */
    public function saveCustomer(array $data): array
    {
        $customer = filled($data['id'] ?? null) ? Customer::query()->findOrFail($data['id']) : null;
        $this->authorize($customer ? 'update' : 'create', $customer ?? Customer::class);

        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'status' => ['required', 'boolean'],
            'phone' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'inn' => ['nullable', 'array'],
            'inn.*' => ['required', 'string', 'max:50', 'distinct'],
            'address' => ['nullable', 'string', 'max:2000'],
            'note' => ['nullable', 'string', 'max:2000'],
        ], [
            'name.required' => 'Укажите имя клиента.',
            'name.max' => 'Имя не должно быть длиннее 255 символов.',
            'phone.max' => 'Телефон не должен быть длиннее 255 символов.',
            'email.email' => 'Укажите корректный email.',
            'email.max' => 'Email не должен быть длиннее 255 символов.',
            'inn.*.required' => 'ИНН не может быть пустым.',
            'inn.*.max' => 'ИНН не должен быть длиннее 50 символов.',
            'inn.*.distinct' => 'ИНН повторяется.',
            'address.max' => 'Адрес не должен быть длиннее 2000 символов.',
            'note.max' => 'Заметка не должна быть длиннее 2000 символов.',
        ]);

        if ($validator->fails()) {
            return [
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors()->toArray(),
            ];
        }

        $attributes = $validator->validated();
        $attributes['name'] = trim($attributes['name']);
        $attributes['inn'] = array_values(array_map(trim(...), $attributes['inn'] ?? []));

        foreach (['phone', 'email', 'address', 'note'] as $field) {
            if (array_key_exists($field, $attributes)) {
                $attributes[$field] = filled($attributes[$field]) ? trim($attributes[$field]) : null;
            }
        }

        if ($customer) {
            $customer->update($attributes);

            return ['success' => true, 'message' => 'Клиент «'.$customer->name.'» обновлён'];
        }

        $customer = Customer::query()->create($attributes);

        return ['success' => true, 'message' => 'Клиент «'.$customer->name.'» создан'];
    }

    public function toggleStatus(int $customerId, bool $status): bool
    {
        $customer = Customer::query()->findOrFail($customerId);

        Gate::authorize('update', $customer);

        $customer->update(['status' => $status]);

        return (bool) $customer->status;
    }

    /**
     * @param  list<int>  $ids  customer ids in the order they are shown
     */
    public function exportCustomers(array $ids): BinaryFileResponse
    {
        Gate::authorize('viewAny', Customer::class);
        Validator::make(['ids' => $ids], [
            'ids' => ['array'],
            'ids.*' => ['integer', 'distinct'],
        ])->validate();

        $rows = $this->rows()->keyBy('id');
        $exportRows = collect($ids)
            ->map(fn (int $id): ?array => $rows->get($id))
            ->filter()
            ->values()
            ->map(fn (array $row, int $index): array => [
                $index + 1,
                $row['name'],
                (string) $row['phone'],
                (string) $row['email'],
                implode(', ', $row['inn']),
                (string) $row['address'],
                (string) $row['note'],
                $row['debt_uzs'] ?: null,
                $row['debt_usd'] ?: null,
                $row['status'] ? 'Активный' : 'В архиве',
            ])
            ->all();

        return Excel::download(
            new TableExport(['№', 'Наименование / Имя', 'Телефон', 'Email', 'ИНН', 'Адрес', 'Заметка', 'Долг (сум)', 'Долг ($)', 'Статус'], $exportRows),
            'klienty-'.today()->format('Y-m-d').'.xlsx',
        );
    }

    /**
     * Every customer with its current debt, as the "Должники" page counts it.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function rows(): Collection
    {
        $user = auth()->user();
        $debts = DebtorResource::debtorsQuery()
            ->whereNotNull('customer_id')
            ->get(['customer_id', 'uzs_balance', 'usd_balance'])
            ->keyBy('customer_id');

        return Customer::query()
            ->orderBy('name')
            ->orderBy('id')
            ->get()
            ->map(function (Customer $customer) use ($debts, $user): array {
                /** @var DebtLedger|null $debt */
                $debt = $debts->get($customer->id);
                $canView = $user->can('view', $customer);

                return [
                    'id' => $customer->id,
                    'name' => $customer->name,
                    'phone' => $customer->phone,
                    'email' => $customer->email,
                    'inn' => array_values($customer->inn ?? []),
                    'address' => $customer->address,
                    'note' => $customer->note,
                    'status' => (bool) $customer->status,
                    'created_at' => $customer->created_at?->toDateString(),
                    'debt_uzs' => max(0, (float) $debt?->uzs_balance),
                    'debt_usd' => max(0, (float) $debt?->usd_balance),
                    'view_url' => $canView ? CustomerResource::getUrl('view', ['record' => $customer]) : null,
                    'can_pay' => $canView,
                    'can_update' => $user->can('update', $customer),
                    'can_delete' => $user->can('delete', $customer),
                ];
            });
    }

    /**
     * A customer payment from the list keeps the rule of the former table row action: whoever may
     * open the customer may take a payment from them.
     */
    protected function authorizePaymentDialog(?int $customerId): void
    {
        $customer = $customerId ? Customer::query()->find($customerId) : null;

        if ($customer) {
            Gate::authorize('view', $customer);

            return;
        }

        abort_unless(auth()->user()->can('View:Customer'), 403);
    }

    /**
     * Payments are only created here; they are changed on the payments page.
     *
     * @param  array<string, mixed>  $data
     */
    protected function authorizePaymentSave(?OrderPayment $payment, array $data): void
    {
        abort_if($payment !== null, 403);

        $this->authorizePaymentDialog(is_numeric($data['customer_id'] ?? null) ? (int) $data['customer_id'] : null);
    }
}
