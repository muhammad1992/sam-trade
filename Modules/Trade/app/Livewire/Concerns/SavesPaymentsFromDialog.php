<?php

namespace Modules\Trade\Livewire\Concerns;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\CashboxCategory;
use Modules\Cash\Services\CurrencyRateService;
use Modules\Trade\Models\Order;
use Modules\Trade\Models\OrderPayment;

/**
 * Backend of the PrimeVue payment dialog (`PaymentsApp/PaymentFormDialog.vue`): the customer's orders,
 * the dollar rate of the payment date and saving the payment. The payment observers then allocate it
 * and update the debt ledger and the cashbox balances.
 */
trait SavesPaymentsFromDialog
{
    /**
     * Allows the current user to open the dialog, optionally for the given customer.
     */
    abstract protected function authorizePaymentDialog(?int $customerId): void;

    /**
     * Allows the current user to create a payment from the given data, or to change the given payment.
     *
     * @param  array<string, mixed>  $data
     */
    abstract protected function authorizePaymentSave(?OrderPayment $payment, array $data): void;

    /**
     * @return array{
     *     cashboxes: list<array{id: int, name: string, category_id: ?int}>,
     *     cashbox_categories: list<array{id: int, name: string}>,
     *     today: string,
     * }
     */
    private function paymentDialogOptions(): array
    {
        return [
            'cashboxes' => Cashbox::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'category_id'])->toArray(),
            'cashbox_categories' => CashboxCategory::query()->orderBy('id')->get(['id', 'name'])->toArray(),
            'today' => today()->toDateString(),
        ];
    }

    /**
     * Orders of the customer that a payment can be linked to, newest first, with their open debt.
     *
     * @return list<array{id: int, label: string, debt: float, currency_id: int, currency: ?string}>
     */
    public function customerOrders(int $customerId): array
    {
        $this->authorizePaymentDialog($customerId);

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
        $this->authorizePaymentDialog(null);

        return app(CurrencyRateService::class)->usdRate($date);
    }

    /**
     * Creates a payment from the dialog, or updates the one whose id is given.
     *
     * @param  array<string, mixed>  $data
     * @return array{success: bool, message: string, errors?: array<string, list<string>>}
     */
    public function savePayment(array $data): array
    {
        $payment = filled($data['id'] ?? null) ? OrderPayment::query()->findOrFail($data['id']) : null;
        $this->authorizePaymentSave($payment, $data);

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
}
