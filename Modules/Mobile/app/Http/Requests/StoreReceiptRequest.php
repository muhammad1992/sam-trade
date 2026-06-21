<?php

namespace Modules\Mobile\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreReceiptRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'date' => ['nullable', 'date'],
            'warehouse_id' => ['required', 'integer', 'exists:warehouses,id'],
            'package_barcode' => ['nullable', 'string', 'max:255'],
            'rows' => ['required', 'array', 'min:1'],
            'rows.*.item_id' => ['required', 'integer', 'exists:goods,id'],
            'rows.*.amount' => ['nullable', 'numeric', 'min:0'],
            'rows.*.barcodes' => ['nullable', 'array'],
            'rows.*.barcodes.*' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rows.required' => 'Добавьте хотя бы одно устройство',
            'warehouse_id.required' => 'Выберите склад',
        ];
    }
}
