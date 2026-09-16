<?php

namespace Modules\Mobile\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Mobil sotuv qoralamasi: narx, valyuta, to'lov yuborilmaydi.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'request_key' => ['nullable', 'uuid'],
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
            'warehouse_id' => ['required', 'integer', 'exists:warehouses,id'],
            'date' => ['nullable', 'date'],
            'note' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_id' => ['required', 'integer', 'exists:goods,id'],
            'items.*.amount' => ['nullable', 'numeric', 'min:0'],
            'items.*.barcodes' => ['nullable', 'array'],
            'items.*.barcodes.*' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'request_key.uuid' => 'Передайте корректный ключ запроса.',
            'items.required' => 'Добавьте хотя бы один товар',
            'warehouse_id.required' => 'Выберите склад',
        ];
    }
}
