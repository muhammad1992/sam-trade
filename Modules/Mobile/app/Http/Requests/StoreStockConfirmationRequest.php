<?php

namespace Modules\Mobile\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreStockConfirmationRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'request_key' => ['required', 'uuid'],
            'package_barcode' => ['nullable', 'string', 'starts_with:C', 'max:255'],
            'barcodes' => ['required', 'array', 'min:1', 'max:1000'],
            'barcodes.*' => ['required', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'request_key.required' => 'Передайте ключ запроса.',
            'request_key.uuid' => 'Передайте корректный ключ запроса.',
            'package_barcode.starts_with' => 'Штрихкод коробки должен начинаться с C.',
            'barcodes.required' => 'Отсканируйте хотя бы одно устройство.',
            'barcodes.min' => 'Отсканируйте хотя бы одно устройство.',
            'barcodes.max' => 'За один раз можно подтвердить не более 1000 устройств.',
            'barcodes.*.required' => 'Заводской номер не может быть пустым.',
            'barcodes.*.max' => 'Заводской номер не должен превышать 255 символов.',
            'note.max' => 'Примечание не должно превышать 2000 символов.',
        ];
    }
}
