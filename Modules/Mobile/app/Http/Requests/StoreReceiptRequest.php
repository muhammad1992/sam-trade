<?php

namespace Modules\Mobile\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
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
            'request_key' => ['nullable', 'uuid'],
            'date' => ['nullable', 'date'],
            'warehouse_id' => ['required', 'integer', 'exists:warehouses,id'],
            'rows' => ['required', 'array', 'min:1'],
            'rows.*.item_id' => ['required', 'integer', 'exists:goods,id'],
            'rows.*.amount' => ['required', 'numeric', 'min:0'],
            'rows.*.package_barcode' => ['nullable', 'string', 'max:255'],
            'rows.*.barcodes' => ['nullable', 'array'],
            'rows.*.barcodes.*' => ['required', 'string', 'max:255', 'distinct:strict'],
        ];
    }

    /**
     * Bitta korobka (package_barcode) faqat BITTA modelga (item_id) tegishli
     * bo'lishi mumkin — DevicePackage.model_id yagona.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            /** @var array<string, array<int, true>> $itemsByPackage */
            $itemsByPackage = [];

            foreach ((array) $this->input('rows', []) as $row) {
                $packageBarcode = $row['package_barcode'] ?? null;
                if (! is_string($packageBarcode) || trim($packageBarcode) === '') {
                    continue;
                }

                $itemsByPackage[trim($packageBarcode)][(int) ($row['item_id'] ?? 0)] = true;
            }

            foreach ($itemsByPackage as $packageBarcode => $itemIds) {
                if (count($itemIds) > 1) {
                    $validator->errors()->add(
                        'rows',
                        "Коробка {$packageBarcode} может содержать только один тип товара",
                    );
                }
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'request_key.uuid' => 'Передайте корректный ключ запроса.',
            'rows.required' => 'Добавьте хотя бы одно устройство',
            'warehouse_id.required' => 'Выберите склад',
            'rows.*.amount.required' => 'Укажите количество товара отдельно от заводских номеров',
            'rows.*.barcodes.*.distinct' => 'Заводской номер указан несколько раз',
        ];
    }
}
